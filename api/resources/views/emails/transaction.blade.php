@extends('emails.layout')

@php
  use App\Domain\Transaction\Enums\TransactionType;

  $amount     = 'R$ ' . number_format((float) $transaction->amount, 2, ',', '.');
  $createdAt  = $transaction->created_at?->timezone('America/Sao_Paulo')->format('d/m/Y \à\s H:i:s');
  $type       = $transaction->type->value;   // deposit | transfer | reversal

  // Resolve "other party" name (LGPD: show only name, never document/CPF)
  $otherParty = null;
  if ($role === 'sender') {
      $otherParty = $transaction->recipient?->name;
  } elseif ($role === 'recipient' && $type !== 'deposit') {
      $otherParty = $transaction->sender?->name;
  }

  // Emoji + color by context
  [$emoji, $statusColor, $amountColor] = match(true) {
      $context === 'reversal'  => ['↩️',  '#6f42c1', '#6f42c1'],
      $context === 'scheduled' => ['⏳',  '#fd7e14', '#fd7e14'],
      $type === 'deposit'      => ['📥',  '#198754', '#198754'],
      $role  === 'sender'      => ['📤',  '#dc3545', '#dc3545'],
      default                  => ['📩',  '#198754', '#198754'],
  };

  // Title and subtitle
  $title = match(true) {
      $context === 'reversal'                => 'Estorno realizado',
      $context === 'scheduled'               => 'Transferência DOC/TED agendada',
      $type === 'deposit'                    => 'Depósito recebido',
      $role === 'sender' && $type === 'transfer' => 'Transferência enviada',
      default                                => 'Transferência recebida',
  };

  $subtitle = match(true) {
      $context === 'reversal'  => 'Uma transação foi estornada na sua conta.',
      $context === 'scheduled' => 'Sua transferência foi processada e será creditada em breve.',
      $type === 'deposit'      => 'Seu depósito foi processado com sucesso.',
      $role === 'sender'       => 'Sua transferência foi concluída com sucesso.',
      default                  => 'Você recebeu uma transferência.',
  };

  // Metadata: show transfer type and scheduled time for DOC/TED
  $transferType  = $transaction->metadata['transfer_type'] ?? null;
  $scheduledAt   = isset($transaction->metadata['scheduled_at'])
      ? \Carbon\Carbon::parse($transaction->metadata['scheduled_at'])
          ->timezone('America/Sao_Paulo')
          ->format('d/m/Y \à\s H:i:s')
      : null;
@endphp

@section('title', $title . ' — Carteira Digital')

@section('content')

  {{-- Ícone + Título --}}
  <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:28px;">
    <tr>
      <td align="center">
        <div style="width:64px;height:64px;background-color:#f8f9fa;border-radius:50%;font-size:32px;line-height:64px;text-align:center;">
          {{ $emoji }}
        </div>
        <h2 style="margin:16px 0 8px;font-size:22px;font-weight:700;color:#212529;">{{ $title }}</h2>
        <p style="margin:0;font-size:15px;color:#6c757d;">{{ $subtitle }}</p>
      </td>
    </tr>
  </table>

  {{-- Saudação --}}
  <p style="margin:0 0 20px;font-size:15px;color:#495057;line-height:1.6;">
    Olá, <strong>{{ $notifiedUser->name }}</strong>!
  </p>

  {{-- Destaque do valor --}}
  <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:24px;">
    <tr>
      <td align="center" style="background-color:#f8f9fa;border-radius:10px;padding:20px 24px;">
        <p style="margin:0 0 4px;font-size:13px;font-weight:600;color:#6c757d;text-transform:uppercase;letter-spacing:0.5px;">Valor</p>
        <p style="margin:0;font-size:32px;font-weight:700;color:{{ $amountColor }};">{{ $amount }}</p>
      </td>
    </tr>
  </table>

  {{-- Caixa de detalhes --}}
  <table width="100%" cellpadding="0" cellspacing="0" border="0"
         style="background-color:#f8f9fa;border-radius:8px;border:1px solid #dee2e6;margin-bottom:24px;">
    <tr>
      <td style="padding:20px 24px;">
        <p style="margin:0 0 12px;font-size:13px;font-weight:600;color:#6c757d;text-transform:uppercase;letter-spacing:0.5px;">
          Detalhes da transação
        </p>

        <table width="100%" cellpadding="0" cellspacing="0" border="0">

          {{-- Tipo --}}
          <tr>
            <td style="padding:7px 0;font-size:14px;color:#495057;width:40%;font-weight:600;">Tipo</td>
            <td style="padding:7px 0;font-size:14px;color:#212529;">
              @if($context === 'reversal') Estorno
              @elseif($context === 'scheduled') DOC/TED (Agendado)
              @elseif($type === 'deposit') Depósito
              @elseif($transferType === 'pix') Transferência PIX
              @elseif($transferType === 'doc_ted') Transferência DOC/TED
              @else Transferência
              @endif
            </td>
          </tr>

          {{-- Outra parte --}}
          @if($otherParty)
          <tr>
            <td style="padding:7px 0;font-size:14px;color:#495057;font-weight:600;border-top:1px solid #dee2e6;">
              {{ $role === 'sender' ? 'Destinatário' : 'Remetente' }}
            </td>
            <td style="padding:7px 0;font-size:14px;color:#212529;border-top:1px solid #dee2e6;">
              {{ $otherParty }}
            </td>
          </tr>
          @endif

          {{-- Descrição --}}
          @if($transaction->description)
          <tr>
            <td style="padding:7px 0;font-size:14px;color:#495057;font-weight:600;border-top:1px solid #dee2e6;">Descrição</td>
            <td style="padding:7px 0;font-size:14px;color:#212529;border-top:1px solid #dee2e6;">
              {{ $transaction->description }}
            </td>
          </tr>
          @endif

          {{-- Data/hora --}}
          <tr>
            <td style="padding:7px 0;font-size:14px;color:#495057;font-weight:600;border-top:1px solid #dee2e6;">Data e hora</td>
            <td style="padding:7px 0;font-size:14px;color:#212529;border-top:1px solid #dee2e6;">{{ $createdAt }}</td>
          </tr>

          {{-- Agendamento --}}
          @if($scheduledAt && $context === 'scheduled')
          <tr>
            <td style="padding:7px 0;font-size:14px;color:#495057;font-weight:600;border-top:1px solid #dee2e6;">Processamento previsto</td>
            <td style="padding:7px 0;font-size:14px;color:#212529;border-top:1px solid #dee2e6;">{{ $scheduledAt }}</td>
          </tr>
          @endif

          {{-- Status --}}
          <tr>
            <td style="padding:7px 0;font-size:14px;color:#495057;font-weight:600;border-top:1px solid #dee2e6;">Status</td>
            <td style="padding:7px 0;font-size:14px;font-weight:600;border-top:1px solid #dee2e6;color:{{ $statusColor }};">
              @if($context === 'scheduled') Agendado
              @elseif($context === 'reversal') Estornado
              @else Concluído
              @endif
            </td>
          </tr>

          {{-- ID de referência (últimas 8 chars do ULID - não expõe dados sensíveis) --}}
          <tr>
            <td style="padding:7px 0;font-size:14px;color:#495057;font-weight:600;border-top:1px solid #dee2e6;">Referência</td>
            <td style="padding:7px 0;font-size:13px;color:#6c757d;border-top:1px solid #dee2e6;font-family:monospace;">
              …{{ substr($transaction->ulid, -8) }}
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>

  {{-- Aviso DOC/TED --}}
  @if($context === 'scheduled')
  <table width="100%" cellpadding="0" cellspacing="0" border="0"
         style="background-color:#fff3cd;border-radius:8px;border-left:4px solid #ffc107;margin-bottom:20px;">
    <tr>
      <td style="padding:14px 18px;">
        <p style="margin:0;font-size:14px;color:#664d03;line-height:1.6;">
          ℹ️ Sua transferência foi aceita e o valor já foi debitado da sua conta.
          O crédito na conta do destinatário ocorrerá automaticamente no horário indicado acima.
        </p>
      </td>
    </tr>
  </table>
  @endif

  <p style="margin:0;font-size:14px;color:#6c757d;line-height:1.6;">
    Caso não reconheça esta transação, entre em contato imediatamente com nosso suporte.
  </p>

@endsection
