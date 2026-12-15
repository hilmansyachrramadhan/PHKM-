@php
    $aiProvider = strtolower((string) config('services.ai.provider', 'openai'));
    $govbotReady = $aiProvider === 'gemini'
        ? filled(config('services.gemini.api_key'))
        : filled(config('services.openai.api_key'));
    $suggestedPrompts = [
        [
            'title' => 'Employee Profiling',
            'prompt' => 'Berapa jumlah pegawai aktif saat ini?',
        ],
        [
            'title' => 'Retirement Information',
            'prompt' => 'Bagaimana proyeksi pensiun dan top 5 satker tahun ini?',
        ],
        [
            'title' => 'Employee Statistics',
            'prompt' => 'Tampilkan ringkasan demografi pegawai berdasarkan jenis pegawai dan pendidikan.',
        ],
        [
            'title' => 'SKP Information',
            'prompt' => 'Bagaimana ringkasan evaluasi kinerja SKP pegawai?',
        ],
        [
            'title' => 'Application Guide',
            'prompt' => 'Bagaimana cara menggunakan fitur pada aplikasi PHKM-?',
        ],
    ];
@endphp

<div id="govbot-root"
    class="govbot-root"
    data-endpoint="{{ route('chatbot.send') }}"
    data-ai-ready="{{ $govbotReady ? '1' : '0' }}">

    {{-- Panel Chatbot (tertutup secara default) --}}
    <section id="govbot-panel"
        class="govbot-panel"
        role="dialog"
        aria-label="GovBOT AI Assistant"
        aria-hidden="true"
        hidden>

        <header class="govbot-header">
            <div class="govbot-header-left">
                <div class="govbot-avatar" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l1.8 4.2L18 9l-4.2 1.8L12 15l-1.8-4.2L6 9l4.2-1.8L12 3z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9L19 15z" />
                    </svg>
                </div>
                <div class="govbot-header-meta">
                    <div class="govbot-title-row">
                        <h2 class="govbot-title">GovBOT</h2>
                        <span class="govbot-subtitle">AI Assistant</span>
                        <span id="govbot-status-badge" class="govbot-status {{ $govbotReady ? 'is-online' : 'is-offline' }}">
                            <span class="govbot-status-dot" aria-hidden="true"></span>
                            <span id="govbot-status-text">{{ $govbotReady ? 'Online' : 'Offline' }}</span>
                        </span>
                    </div>
                    <p class="govbot-description">Your intelligent assistant for employee profiling.</p>
                </div>
            </div>

            <div class="govbot-header-actions">
                <button id="govbot-minimize" type="button" class="govbot-icon-btn" aria-label="Minimize GovBOT" title="Minimize">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14" />
                    </svg>
                </button>
                <button id="govbot-close" type="button" class="govbot-icon-btn" aria-label="Close GovBOT" title="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </header>

        <div id="govbot-body" class="govbot-body">
            <div id="govbot-welcome" class="govbot-welcome">
                <div class="govbot-welcome-badge" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l1.8 4.2L18 9l-4.2 1.8L12 15l-1.8-4.2L6 9l4.2-1.8L12 3z" />
                    </svg>
                </div>
                <h3 class="govbot-welcome-title">Hello! I'm GovBOT</h3>
                <p class="govbot-welcome-text">
                    Your AI assistant for the Employee Profiling System. I'm here to help you navigate the platform and understand actual SIKEP employee data.
                </p>

                <div class="govbot-prompts" role="list">
                    @foreach ($suggestedPrompts as $item)
                        <button type="button"
                            class="govbot-prompt-card"
                            role="listitem"
                            data-govbot-prompt="{{ $item['prompt'] }}">
                            <span class="govbot-prompt-title">{{ $item['title'] }}</span>
                            <span class="govbot-prompt-text">{{ $item['prompt'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div id="govbot-messages" class="govbot-messages" aria-live="polite" hidden></div>

            <div id="govbot-typing" class="govbot-typing" hidden>
                <div class="govbot-msg-avatar" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l1.8 4.2L18 9l-4.2 1.8L12 15l-1.8-4.2L6 9l4.2-1.8L12 3z" />
                    </svg>
                </div>
                <div class="govbot-typing-bubble" aria-label="GovBOT is typing">
                    <span></span><span></span><span></span>
                </div>
            </div>
        </div>

        <footer class="govbot-footer">
            <div class="govbot-input-wrap">
                <textarea id="govbot-input"
                    class="govbot-textarea"
                    rows="1"
                    maxlength="2000"
                    placeholder="Ask GovBOT anything..."
                    aria-label="Message GovBOT"></textarea>
                <button id="govbot-send"
                    type="button"
                    class="govbot-send-btn"
                    disabled
                    aria-label="Send message"
                    title="Send">
                    <svg class="govbot-send-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h13m0 0l-5-5m5 5l-5 5" />
                    </svg>
                    <span class="govbot-send-spinner" aria-hidden="true"></span>
                </button>
            </div>
            <p class="govbot-hint">Enter to send · Shift + Enter for new line</p>
        </footer>
    </section>

    {{-- Floating Trigger (draggable) --}}
    <button id="govbot-trigger"
        type="button"
        class="govbot-trigger"
        aria-label="Open GovBOT AI Assistant"
        aria-expanded="false"
        aria-controls="govbot-panel">
        <span class="govbot-trigger-icon govbot-trigger-icon-open" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l1.7 3.9L17.6 8.6l-3.9 1.7L12 14.2l-1.7-3.9L6.4 8.6l3.9-1.7L12 3z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M7 16.5a5.5 5.5 0 0010 0" />
            </svg>
        </span>
        <span class="govbot-trigger-icon govbot-trigger-icon-close" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
            </svg>
        </span>
        <span class="govbot-trigger-label">GovBOT</span>
    </button>
</div>
