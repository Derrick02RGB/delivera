@extends('layouts.app')

@section('title', 'AI Chatbot Pelanggan')
@section('page_title', 'DELIVERA AI Chatbot')
@section('page_subtitle', 'Tanyakan status pesanan, jadwal pengiriman, dan estimasi kedatangan secara instan')

@section('content')
<div class="ai-banner">
    <h2 style="margin: 0 0 4px;">Halo! Saya Asisten Virtual DELIVERA</h2>
    <p style="margin: 0; opacity: 0.9; font-size: 13.5px;">
        Setiap jawaban diambil langsung dari data pesanan &amp; pengiriman Anda di database DELIVERA (tanpa mengarang status).
    </p>
</div>

<div class="grid-main-side">
    <div class="card">
        <div class="chat-box" id="customerChatBox">
            @forelse($conversations as $conv)
                <div>
                    <div class="chat-msg chat-user">{{ $conv->question }}</div>
                    <div class="chat-meta" style="text-align: right;">Anda • {{ $conv->created_at->format('H:i') }}</div>
                </div>
                <div>
                    <div class="chat-msg chat-ai"><x-ai-text :text="$conv->answer" /></div>
                    <div class="chat-meta">DELIVERA AI ({{ strtoupper($conv->provider) }}) • {{ $conv->created_at->format('H:i') }}</div>
                </div>
            @empty
                <div>
                    <div class="chat-msg chat-ai">Halo! Ada yang bisa saya bantu cek terkait pesanan Anda? Coba ketik misalnya: "Apakah pesanan saya {{ $orders->first()?->order_code ?? 'ORD-0001' }} jadi dikirim hari ini?"</div>
                    <div class="chat-meta">DELIVERA AI</div>
                </div>
            @endforelse
        </div>

        <div style="display: flex; gap: 8px; flex-wrap: wrap; margin: 14px 0 10px;">
            @if($orders->isNotEmpty())
                <button type="button" class="btn btn-outline btn-sm chat-prompt-chip" data-prompt="Halo, pesanan saya {{ $orders->first()->order_code }} sudah sampai mana?">
                    Status {{ $orders->first()->order_code }}
                </button>
            @endif
            <button type="button" class="btn btn-outline btn-sm chat-prompt-chip" data-prompt="Apakah pesanan saya jadi dikirim hari ini?">
                Dikirim hari ini?
            </button>
            <button type="button" class="btn btn-outline btn-sm chat-prompt-chip" data-prompt="Siapa supir dan nomor kendaraan untuk pesanan terbaru saya?">
                Info Supir &amp; Armada
            </button>
        </div>

        <form method="POST" action="{{ route('customer.ai.ask') }}" id="customerChatForm" style="display: flex; gap: 10px;">
            @csrf
            <input type="text" name="question" id="customerQuestionInput" class="form-control" placeholder="Ketik pertanyaan Anda, misal: Pesanan saya ORD-0001 sudah sampai mana?" required>
            <button type="submit" class="btn btn-purple" id="customerChatSubmitBtn" style="white-space: nowrap;">Kirim</button>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Pesanan Anda</h2>
        </div>
        @forelse($orders as $o)
            <div style="padding: 10px; border: 1px solid var(--border); border-radius: 10px; margin-bottom: 10px; font-size: 13px;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <strong>{{ $o->order_code }}</strong>
                    <span class="badge {{ $o->status_badge }}">{{ $o->status_label }}</span>
                </div>
                <div style="color: var(--text-muted); margin-top: 3px;">{{ $o->item_summary }}</div>
            </div>
        @empty
            <p style="color: var(--text-muted);">Belum ada pesanan.</p>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const box = document.getElementById('customerChatBox');
    const form = document.getElementById('customerChatForm');
    const input = document.getElementById('customerQuestionInput');
    const submitBtn = document.getElementById('customerChatSubmitBtn');

    if (box) box.scrollTop = box.scrollHeight;

    document.querySelectorAll('.chat-prompt-chip').forEach((chip) => {
        chip.addEventListener('click', () => {
            if (input) {
                input.value = chip.dataset.prompt;
                input.focus();
            }
        });
    });

    if (form && box && input) {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const q = input.value.trim();
            if (!q) return;

            const userWrap = document.createElement('div');
            userWrap.innerHTML = `<div class="chat-msg chat-user"></div><div class="chat-meta" style="text-align:right;">Anda • Baru saja</div>`;
            userWrap.querySelector('.chat-msg').textContent = q;
            box.appendChild(userWrap);

            const loadingWrap = document.createElement('div');
            loadingWrap.innerHTML = `<div class="chat-msg chat-ai">Memeriksa database DELIVERA...</div>`;
            box.appendChild(loadingWrap);
            box.scrollTop = box.scrollHeight;

            input.value = '';
            submitBtn.disabled = true;

            try {
                const res = await fetch('{{ route('customer.ai.ask') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ question: q }),
                });
                const data = await res.json();
                loadingWrap.innerHTML = `<div class="chat-msg chat-ai"></div><div class="chat-meta">DELIVERA AI (${(data.provider || 'local').toUpperCase()}) • ${data.created_at || 'Baru saja'}</div>`;
                loadingWrap.querySelector('.chat-msg').innerHTML = window.renderDeliveraMarkdown(data.answer || 'Maaf, terjadi kendala saat membaca data.');
            } catch (err) {
                loadingWrap.innerHTML = `<div class="chat-msg chat-ai">Koneksi terputus. Coba kirim ulang pertanyaan Anda.</div>`;
            } finally {
                submitBtn.disabled = false;
                box.scrollTop = box.scrollHeight;
            }
        });
    }
});
</script>
@endpush
