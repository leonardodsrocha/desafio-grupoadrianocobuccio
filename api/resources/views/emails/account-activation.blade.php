@extends('emails.layout')

@section('title', 'Ative sua conta — Carteira Digital')

@section('content')

  {{-- Ícone + Título --}}
  <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:28px;">
    <tr>
      <td align="center">
        <div style="width:64px;height:64px;background-color:#d1e7ff;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:32px;line-height:64px;text-align:center;">
          ✉️
        </div>
        <h2 style="margin:16px 0 8px;font-size:22px;font-weight:700;color:#212529;">Confirme seu e-mail</h2>
        <p style="margin:0;font-size:15px;color:#6c757d;">Quase lá! Clique no botão abaixo para ativar sua conta.</p>
      </td>
    </tr>
  </table>

  {{-- Saudação --}}
  <p style="margin:0 0 16px;font-size:15px;color:#495057;line-height:1.6;">
    Olá, <strong>{{ $user->name }}</strong>!
  </p>
  <p style="margin:0 0 24px;font-size:15px;color:#495057;line-height:1.6;">
    Sua conta na <strong>Carteira Digital</strong> foi criada com sucesso.
    Para ativá-la e garantir a segurança do seu acesso, confirme seu endereço de e-mail clicando no botão abaixo:
  </p>

  {{-- Botão CTA --}}
  <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:28px;">
    <tr>
      <td align="center">
        <a href="{{ $verificationUrl }}"
           style="display:inline-block;padding:14px 36px;background-color:#0d6efd;color:#ffffff;text-decoration:none;font-size:16px;font-weight:600;border-radius:8px;letter-spacing:0.3px;">
          Ativar minha conta
        </a>
      </td>
    </tr>
  </table>

  {{-- Aviso de expiração --}}
  <p style="margin:0 0 16px;font-size:14px;color:#6c757d;line-height:1.6;">
    Este link é válido por <strong>24 horas</strong>.
    Se você não criou esta conta, ignore este e-mail — nenhuma ação será necessária.
  </p>

  {{-- Link alternativo --}}
  <p style="margin:0;font-size:13px;color:#6c757d;line-height:1.6;word-break:break-all;">
    Se o botão não funcionar, copie e cole este link no navegador:<br>
    <a href="{{ $verificationUrl }}" style="color:#0d6efd;">{{ $verificationUrl }}</a>
  </p>

@endsection
