@extends('emails.layout')

@section('title', 'Sua senha foi redefinida — Carteira Digital')

@section('content')

  {{-- Ícone + Título --}}
  <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:28px;">
    <tr>
      <td align="center">
        <div style="width:64px;height:64px;background-color:#d1fae5;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:32px;line-height:64px;text-align:center;">
          🔐
        </div>
        <h2 style="margin:16px 0 8px;font-size:22px;font-weight:700;color:#212529;">Senha redefinida com sucesso</h2>
        <p style="margin:0;font-size:15px;color:#6c757d;">Sua senha foi alterada na Carteira Digital.</p>
      </td>
    </tr>
  </table>

  {{-- Saudação --}}
  <p style="margin:0 0 8px;font-size:16px;color:#333333;font-weight:600;">
    Olá, {{ $user->name }}!
  </p>
  <p style="margin:0 0 24px;font-size:15px;color:#555555;line-height:1.6;">
    Informamos que a senha da sua conta na <strong>Carteira Digital</strong> foi redefinida com sucesso.
    Agora você já pode acessar sua conta com a nova senha.
  </p>

  <!-- Warning box -->
  <table width="100%" cellpadding="0" cellspacing="0" border="0"
         style="background:#fff8e1;border-left:4px solid #f59e0b;border-radius:6px;margin-bottom:24px;">
    <tr>
      <td style="padding:14px 16px;font-size:13px;color:#7c5e00;line-height:1.5;">
        <strong>⚠️ Não foi você?</strong> Se você não realizou essa alteração, entre em contato com o suporte
        imediatamente, pois sua conta pode estar comprometida.
      </td>
    </tr>
  </table>

  <p style="margin:0;font-size:13px;color:#aaaaaa;text-align:center;line-height:1.5;">
    Este é um e-mail automático, não é necessário respondê-lo.
  </p>

@endsection
