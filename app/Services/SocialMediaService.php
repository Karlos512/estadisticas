<?php
namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Carbon\Carbon;


class SocialMediaService
{
    public function getStats(string $url)
    {
        if (Str::contains($url, ['youtube.com', 'youtu.be'])) {
            return $this->getYoutubeStats($url);
        }

        if (Str::contains($url, 'instagram.com')) {
            return $this->getInstagramStats($url);
        }

        if (Str::contains($url, 'facebook.com')) {
            return $this->getFacebookStats($url);
        }

        if (Str::contains($url, 'twitch.tv')) {
            return $this->getTwitchToken($url);
        }

        if (Str::contains($url, 'kick.com')) {
            return $this->getKickStats($url);
        }

        if (Str::contains($url, 'tiktok.com')) {
            return $this->getTiktokStats($url);
        }

        throw new \Exception("Plataforma no soportada o URL inválida.");
    }


    public function getYoutubeStats($url)
    {
        $apiKey = 'AIzaSyC8hSmTH2Hqe0T1g7J2ejzzZFwxD057ELI';

        if (str_contains($url, '/channel/') || str_contains($url, '/c/') || str_contains($url, '/@')) {
            return $this->getYoutubeChannelStats($url, $apiKey);
        }

        return $this->getYoutubeVideoStats($url, $apiKey);
    }

    public function getYoutubeVideoStats($url, $apiKey)
    {
        preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $url, $match);
        $videoId = $match[1] ?? null;

        // ...................................
        $response = \Illuminate\Support\Facades\Http::get("https://www.googleapis.com/youtube/v3/videos", [
            'part' => 'statistics,snippet,liveStreamingDetails',
            'id' => $videoId,
            'key' => $apiKey,
        ]);

        $item = $response->json()['items'][0] ?? null;
        if (!$item) throw new \Exception("Video o Live no encontrado.");

        $liveDetails = $item['liveStreamingDetails'] ?? null;

        $isLive = isset($item['snippet']['liveBroadcastContent']) && $item['snippet']['liveBroadcastContent'] === 'live';

        return [
            'platform' => 'YouTube',
            'type' => $isLive ? 'LIVE' : 'Video',
            'title' => $item['snippet']['title'],
            'thumbnail' => $item['snippet']['thumbnails']['high']['url'],
            'published_at' => \Carbon\Carbon::parse($item['snippet']['publishedAt'])->format('d/m/Y'),
            'metrics' => [
                'Vistas Totales' => $item['statistics']['viewCount'],
                'Likes' => $item['statistics']['likeCount'] ?? 0,
                'Espectadores 🔥' => $isLive ? ($liveDetails['concurrentViewers'] ?? 'Iniciando...') : 'Finalizado',
                'Comentarios' => $item['statistics']['commentCount'] ?? 0,
            ],
            'live_info' => $liveDetails ? [
                'scheduled_start' => $liveDetails['scheduledStartTime'] ?? null,
                'actual_start' => $liveDetails['actualStartTime'] ?? null,
            ] : null
        ];

    }

    public function getYoutubeChannelStats($url, $apiKey)
    {
        $identifier = null;
        if (preg_match('/@([\w\.\-]+)/', $url, $matches)) {
            $params = ['forHandle' => $matches[1]];
        } else {
            $parts = explode('/', rtrim($url, '/'));
            $params = ['id' => end($parts)];
        }

        $response = \Illuminate\Support\Facades\Http::get("https://www.googleapis.com/youtube/v3/channels", array_merge([
            'part' => 'statistics,snippet',
            'key' => $apiKey,
        ], $params));

        $item = $response->json()['items'][0] ?? null;
        if (!$item) throw new \Exception("Canal no encontrado.");

        return [
            'platform' => 'YouTube',
            'type' => 'channel',
            'title' => $item['snippet']['title'],
            'thumbnail' => $item['snippet']['thumbnails']['high']['url'], // Foto de perfil
            'published_at' => \Carbon\Carbon::parse($item['snippet']['publishedAt'])->format('d/m/Y'), // Fecha formateada
            'metrics' => [
                'Suscriptores' => $item['statistics']['subscriberCount'],
                'Videos' => $item['statistics']['videoCount'],
                'Vistas Totales' => $item['statistics']['viewCount'],
            ]
        ];
    }



    public function getInstagramStats($url)
    {
        $rapidApiKey = '3f011bedccmsh0e4ebd5d16f1eaap14d4f8jsn227b262ce809';

        $response = Http::withHeaders([
            'x-rapidapi-key' => $rapidApiKey,
            'x-rapidapi-host' => 'instagram-statistics-api.p.rapidapi.com'
        ])->get('https://instagram-statistics-api.p.rapidapi.com/posts/one', [
            'postUrl' => $url
        ]);

        if ($response->failed()) {
            throw new \Exception("Error al consultar Instagram: " . ($response->json()['message'] ?? 'Servicio no disponible'));
        }

        $data = $response->json();

        return [
            'platform' => 'Instagram',
            'type' => $data['type'] ?? 'post', // post, video, reel
            'title' => Str::limit($data['caption'] ?? 'Publicación de Instagram', 60),
            'thumbnail' => $data['data']['postImage'] ?? null,
            'published_at' => 'Reciente',
            'metrics' => [
                'Likes' => $data['data']['likes'] ?? 0,
                'Comentarios' => $data['data']['comments'] ?? 0,
                'Vistas' => $data['data']['views'] ?? 0,
            ]
        ];
    }

    public function getFacebookStats($url)
    {
        $rapidApiKey = '3f011bedccmsh0e4ebd5d16f1eaap14d4f8jsn227b262ce809';

        $response = Http::withHeaders([
            'x-rapidapi-key' => $rapidApiKey,
            'x-rapidapi-host' => 'facebook-scraper-api4.p.rapidapi.com'
        ])->get('https://facebook-scraper-api4.p.rapidapi.com/get_facebook_post_details', [
            'link' => $url
        ]);

        if ($response->failed()) {
            throw new \Exception("Error al consultar facebook: " . ($response->json()['message'] ?? 'Servicio no disponible'));
        }

        $data = $response->json();
        $data = $data['0'];
        // dd($data);

        return [
            'platform' => 'Facebook',
            'type' => $data['values']['is_media'] ?? 'post', // post, video, reel
            'title' => Str::limit($data['values']['text'] ?? 'Publicación de Facebook', 60),
            'thumbnail' => $data['values']['photo_image'] ?? null,
            'published_at' => 'Reciente',
            'metrics' => [
                'Likes' => $data['reactions']['total_reaction_count'] ?? 0,
                'Comentarios' => $data['details']['comments_count'] ?? 0,
                'Vistas' => $data['data']['views'] ?? 0,
            ]
        ];
    }

    public function getTiktokStats($url)
    {
        $rapidApiKey = '3f011bedccmsh0e4ebd5d16f1eaap14d4f8jsn227b262ce809';

        $response = Http::withHeaders([
            'x-rapidapi-key' => $rapidApiKey,
            'x-rapidapi-host' => 'tiktok-scraper2.p.rapidapi.com'
        ])->get('https://tiktok-scraper2.p.rapidapi.com/video/info', [
            'video_url' => $url
        ]);

        if ($response->failed()) {
            throw new \Exception("Error al consultar tiktok: " . ($response->json()['message'] ?? 'Servicio no disponible'));
        }

        $data = $response->json();

        return [
            'platform' => 'Tiktok',
            'type' => $data['author']['nickname'] ?? 'post', // post, video, reel
            'title' => Str::limit($data['desc'] ?? 'Video de Tiktok', 60),
            'thumbnail' => $data['author']['avatar_thumb']['url_list']['0'] ?? null,
            'published_at' => \Carbon\Carbon::parse($data['create_time'])->format('d/m/Y'), // Fecha formateada
            'metrics' => [
                'Likes' => $data['statistics']['digg_count'] ?? 0,
                'Comentarios' => $data['statistics']['comment_count'] ?? 0,
                'Vistas' => $data['statistics']['play_count'] ?? 0, //
                'Shares' => $data['statistics']['share_count'] ?? 0,
            ]
        ];
    }

    // 1oaeuugymdfnuua6kdzf2zzhpklqxg
    // 1bzlvg9tmbuc4sn006xae1hv6osqs0
    private function getTwitchToken()
    {
        $response = Http::asForm()->post('https://id.twitch.tv/oauth2/token', [
            'client_id'     => '1oaeuugymdfnuua6kdzf2zzhpklqxg',//config('1oaeuugymdfnuua6kdzf2zzhpklqxg'),
            'client_secret' => '1bzlvg9tmbuc4sn006xae1hv6osqs0',//config('1bzlvg9tmbuc4sn006xae1hv6osqs0'),
            'grant_type'    => 'client_credentials',
        ]);

        return $response->json()['access_token'];
    }

    public function getTwitchStats($url)
    {
        $token = $this->getTwitchToken();
        $clientId = '1oaeuugymdfnuua6kdzf2zzhpklqxg';

        $username = Str::afterLast(rtrim($url, '/'), '/');

        $userResponse = Http::withHeaders([
            'Authorization' => 'Bearer ' . $token,
            'Client-Id'     => $clientId,
        ])->get("https://api.twitch.tv/helix/users", ['login' => $username]);

        $userData = $userResponse->json()['data'][0] ?? null;
        if (!$userData) throw new \Exception("No se encontró el canal de Twitch.");

        $userId = $userData['id'];

        $streamResponse = Http::withHeaders([
            'Authorization' => 'Bearer ' . $token,
            'Client-Id'     => $clientId,
        ])->get("https://api.twitch.tv/helix/streams", ['user_id' => $userId]);

        $streamData = $streamResponse->json()['data'][0] ?? null;
        $isLive = !is_null($streamData);

        $followResponse = Http::withHeaders([
            'Authorization' => 'Bearer ' . $token,
            'Client-Id'     => $clientId,
        ])->get("https://api.twitch.tv/helix/channels/followers", ['broadcaster_id' => $userId]);

        return [
            'platform' => 'Twitch',
            'type'     => $isLive ? 'LIVE' : 'Canal',
            'title'    => $userData['display_name'],
            'thumbnail' => $userData['profile_image_url'],
            'published_at' => Carbon::parse($userData['created_at'])->format('d/m/Y'),
            'metrics'  => [
                'Seguidores'   => $followResponse->json()['total'] ?? 0,
                'Estado'       => $isLive ? 'Transmitiendo' : 'Offline',
                'Espectadores' => $isLive ? ($streamData['viewer_count'] ?? 0) : 0,
                'Juego'        => $isLive ? ($streamData['game_name'] ?? 'N/A') : 'N/A',
            ]
        ];
    }

        public function getKickStats($url)
    {
        $channelName = Str::afterLast(rtrim($url, '/'), '/');

        $response = Http::withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
        ])->get("https://kick.com/api/v1/channels/{$channelName}");

        if ($response->failed()) {
            dd($response);
            throw new \Exception("No se pudieron obtener datos de Kick. El sitio podría estar protegido.");
        }

        $data = $response->json();

        $isLive = isset($data['livestream']) && $data['livestream'] !== null;

        return [
            'platform' => 'Kick',
            'type'     => $isLive ? 'LIVE' : 'Canal',
            'title'    => $data['user']['username'] ?? $channelName,
            'thumbnail' => $data['user']['profile_pic'] ?? null,
            'published_at' => 'N/A', // Kick no muestra fecha de creación fácilmente
            'metrics'  => [
                'Seguidores'   => $data['followersCount'] ?? 0,
                'Estado'       => $isLive ? 'Transmitiendo' : 'Offline',
                'Espectadores' => $isLive ? ($data['livestream']['viewer_count'] ?? 0) : 0,
                'Categoría'    => $isLive ? ($data['livestream']['categories'][0]['name'] ?? 'N/A') : 'N/A',
            ]
        ];
    }

}