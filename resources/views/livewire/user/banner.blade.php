{{-- <div>
</div> --}}


    <div>
        <div class="social-analyzer-container">
            <h2>Métricas de Redes Sociales</h2>

            <div class="input-group">
                <input type="text" wire:model="url" placeholder="Pega el enlace aquí..." class="input-social">


                <button wire:click="analyze()" wire:loading.attr="disabled" class="btn-analyze">
                    <span wire:loading.remove>Obtener Datos</span>
                    <span wire:loading>Cargando...</span>
                </button>
            </div>

            @if (session()->has('error'))
                <div class="error-msg">{{ session('error') }}</div>
            @endif

            @if($stats ?? null)


                <div class="results-grid">
                    <div class="card-header" style="display: flex; align-items: center; gap: 20px;">
                        @if($stats['thumbnail'] ?? null)
                            <img src="{{ $stats['thumbnail'] }}"
                                alt="Thumbnail"
                                style="width: 120px; height: auto; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.2);">
                        @endif

                        <div>
                            <small style="color: #2563eb; font-weight: bold;">
                                {{ strtoupper($stats['platform']) }} ({{ ucfirst($stats['type']) }})
                                @if($stats['type'] === 'LIVE')
                                <span style="color: red; font-size: 14px; margin-left: 10px;">
                                    ● EN VIVO
                                </span>
                                @endif
                            </small>
                            <h3 style="margin: 5px 0;">{{ $stats['title'] }}</h3>

                            <p style="margin: 0; font-size: 13px; color: #64748b;">
                                <strong>Publicado el:</strong> {{ $stats['published_at'] }}
                            </p>
                        </div>
                    </div>

                    @foreach($stats['metrics'] as $label => $value)
                        <div class="stat-card">
                            <span class="stat-label">{{ $label }}</span>
                            <span class="stat-value">{{ is_numeric($value) ? number_format($value) : $value }}</span>
                        </div>
                    @endforeach
                </div>

            @endif
        </div>
    </div>

