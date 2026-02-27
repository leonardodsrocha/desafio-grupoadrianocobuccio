@extends('emails.layout')

@section('title', 'Redefinição de senha — Carteira Digital')

@section('content')
  <p style="margin:0 0 8px;font-size:16px;color:#333333;font-weight:600;">
    Olá, {{ $user->name }}!
  </p>
  <p style="margin:0 0 24px;font-size:15px;color:#555555;line-height:1.6;">
    Recebemos uma solicitação para redefinir a senha da sua conta na
    <strong>Carteira Digital</strong>. Clique no botão abaixo para criar uma nova senha.
  </p>

  <!-- CTA Button -->
  <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:24px;">
    <tr>
      <td align="center">
        <a href="{{ $resetUrl }}"
           style="display:inline-block;background:#0d6efd;color:#ffffff;text-decoration:none;
                  font-size:15px;font-weight:600;padding:14px 36px;border-radius:8px;
                  letter-spacing:0.2px;">
          Redefinir senha
        </a>
      </td>
    </tr>
  </table>

  <!-- Expiry notice -->
  <p style="margin:0 0 16px;font-size:13px;color:#888888;text-align:center;">
    ⏱️ Este link expira em <strong>60 minutos</strong>.
  </p>

  <!-- Warning box -->
  <table width="100%" cellpadding="0" cellspacing="0" border="0"
         style="background:#fff8e1;border-left:4px solid #f59e0b;border-radius:6px;margin-bottom:24px;">
    <tr>
      <td style="padding:14px 16px;font-size:13px;color:#7c5e00;line-height:1.5;">
        <strong>⚠️ Segurança:</strong> Se você não solicitou a redefinição de senha, ignore este e-mail.
        Sua senha permanece a mesma e nenhuma alteração foi feita.
      </td>
    </tr>
  </table>

  <!-- Fallback link -->
  <p style="margin:0;font-size:12px;color:#aaaaaa;word-break:break-all;line-height:1.5;">
    Se o botão não funcionar, copie e cole o link abaixo no seu navegador:<br>
    <span style="color:#0d6efd;">{{ $resetUrl }}</span>
  </p>
@endsection
