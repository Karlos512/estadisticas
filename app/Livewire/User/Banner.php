<?php

namespace App\Livewire\User;

use Livewire\Component;
use App\Services\SocialMediaService;

class Banner extends Component
{
    public $url = '';
    public $stats = null;
    public $loading = false;

    protected $rules = [
        'url' => 'required|url',
    ];

    public function analyze(SocialMediaService $service)
    {
        $this->validate(['url' => 'required|url']);

        try {
            // dd($this->url);

            if (str_contains($this->url, 'facebook.com')) {
                $this->stats = $service->getFacebookStats($this->url);
            } elseif (str_contains($this->url, 'instagram.com')) {
                $this->stats = $service->getInstagramStats($this->url);
            } elseif (str_contains($this->url, 'youtube.com') || str_contains($this->url, 'youtu.be')) {
                $this->stats = $service->getYoutubeStats($this->url);
            } elseif (str_contains($this->url, 'twitch.tv')) {
                $this->stats = $service->getTwitchStats($this->url);
            } elseif (str_contains($this->url, 'kick.com')) {
                $this->stats = $service->getKickStats($this->url);
            }elseif (str_contains($this->url, 'tiktok.com')) {
                $this->stats = $service->getTiktokStats($this->url);
            }else {
                throw new \Exception("Plataforma no soportada aún.");
            }
        } catch (\Exception $e) {
            session()->flash('error', $e->getMessage());
            $this->stats = null;
        }
    }

    public function render()
    {
        return view('livewire.user.banner');
    }

}
