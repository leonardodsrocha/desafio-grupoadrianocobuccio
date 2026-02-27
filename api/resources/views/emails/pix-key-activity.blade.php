@extends('emails.layout')

@php
  $typeLabels = [
      'email'    => 'E-mail',
      'phone'    => 'Telefone',
      'document' => 'CPF/CNPJ',
  ];
  $typeLabel = $typeLabels[$pixKey->type->value ?? $pixKey->type] ?? 'Chave';

  // Mask the key value to protect sensitive data (LGPD)
  $rawKey = $pixKey->key;
  $maskedKey = match($pixKey->type->value ?? $pixKey->type) {
      'email'    => preg_replace('/(?<=.{2}).(?=.*@)/u', '*', $rawKey),
      'phone'    => substr($rawKey, 0, -4) === '' ? $rawKey : preg_replace('/\d(?=\d{4})/', '*', $rawKey),
      'document' => strlen($rawKey) >= 6
          ? substr($rawKey, 0, 3) . str_repeat('*', strlen($rawKey) - 6) . substr($rawKey, -3)
          : '***',
      default    => $rawKey,
  };

  [$emoji, $actionLabel, $bgColor, $borderColor, $textColor] = match($action) {
      'created'     => ['🔑', 'cadastrada', '#d1e7ff', '#0d6efd', '#084298'],
      'activated'   => ['✅', 'ativada',    '#d1e7dd', '#198754', '#0a3622'],
      'deactivated' => ['🚫', 'desativada', '#f8d7da', '#dc3545', '#58151c'],
      default       => ['🔑', 'alterada',   '#f8f9fa', '#6c757d', '#212529'],
  };

  $createdAt = now()->timezone('America/Sao_Paulo')->format('d/m/Y \à\s H:i:s');
@endphp

@section('title', 'Chave PIX ' . $actionLabel . ' — Carteira Digital')

@section('content')

  {{-- Ícone + Título --}}
  <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:28px;">
    <tr>
      <td align="center">
        <div style="width:64px;height:64px;background-color:{{ $bgColor }};border-radius:50%;font-size:32px;line-height:64px;text-align:center;">
          {{ $emoji }}
        </div>
        <h2 style="margin:16px 0 8px;font-size:22px;font-weight:700;color:#212529;">
          Chave PIX {{ $actionLabel }}
        </h2>
        <p style="margin:0;font-size:15px;color:#6c757d;">
          Uma chave PIX da sua conta foi {{ $actionLabel }}.
        </p>
      </td>
    </tr>
  </table>

  {{-- Saudação --}}
  <p style="margin:0 0 20px;font-size:15px;color:#495057;line-height:1.6;">
    Olá, <strong>{{ $user->name }}</strong>!
  </p>

  {{-- Caixa de destaque --}}
  <table width="100%" cellpadding="0" cellspacing="0" border="0"
         style="background-color:{{ $bgColor }};border-radius:10px;border:1px solid {{ $borderColor }};margin-bottom:24px;">
    <tr>
      <td style="padding:20px 24px;">
        <p style="margin:0 0 12px;font-size:13px;font-weight:600;color:{{ $textColor }};text-transform:uppercase;letter-spacing:0.5px;">
          Chave PIX {{ $actionLabel }}
        </p>
        <table width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr>
            <td style="padding:6px 0;font-size:14px;color:#495057;width:40%;font-weight:600;">Tipo</td>
            <td style="padding:6px 0;font-size:14px;color:#212529;">{{ $typeLabel }}</td>
          </tr>
          <tr>
            <td style="padding:6px 0;font-size:14px;color:#495057;font-weight:600;border-top:1px solid rgba(0,0,0,0.08);">Chave</td>
            <td style="padding:6px 0;font-size:14px;color:#212529;font-family:monospace;border-top:1px solid rgba(0,0,0,0.08);">
              {{ $maskedKey }}
            </td>
          </tr>
          <tr>
            <td style="padding:6px 0;font-size:14px;color:#495057;font-weight:600;border-top:1px solid rgba(0,0,0,0.08);">Status</td>
            <td style="padding:6px 0;font-size:14px;font-weight:600;border-top:1px solid rgba(0,0,0,0.08);color:{{ $textColor }};">
              {{ $emoji }} {{ ucfirst($actionLabel) }}
            </td>
          </tr>
          <tr>
            <td style="padding:6px 0;font-size:14px;color:#495057;font-weight:600;border-top:1px solid rgba(0,0,0,0.08);">Data e hora</td>
            <td style="padding:6px 0;font-size:14px;color:#212529;border-top:1px solid rgba(0,0,0,0.08);">{{ $createdAt }}</td>
          </tr>
        </table>
      </td>
    </tr>
  </table>

  {{-- Aviso de segurança --}}
  <table width="100%" cellpadding="0" cellspacing="0" border="0"
         style="background-color:#fff8e1;border-radius:8px;border-left:4px solid #ffc107;margin-bottom:20px;">
    <tr>
      <td style="padding:14px 18px;">
        <p style="margin:0;font-size:14px;color:#664d03;line-height:1.6;">
          ⚠️ <strong>Não foi você?</strong> Se você não realizou esta ação, acesse sua conta imediatamente
          e entre em contato com nosso suporte para proteger seus dados.
        </p>
      </td>
    </tr>
  </table>

  <p style="margin:0;font-size:14px;color:#6c757d;line-height:1.6;">
    Suas chaves PIX podem ser gerenciadas a qualquer momento no menu <strong>Chaves PIX</strong> da sua conta.
  </p>

@endsection
