@extends('emails.layout')

@section('title', 'Novo acesso à sua conta — Carteira Digital')

@section('content')

  {{-- Ícone + Título --}}
  <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:28px;">
    <tr>
      <td align="center">
        <div style="width:64px;height:64px;background-color:#fff3cd;border-radius:50%;font-size:32px;line-height:64px;text-align:center;">
          🔐
        </div>
        <h2 style="margin:16px 0 8px;font-size:22px;font-weight:700;color:#212529;">Novo acesso detectado</h2>
        <p style="margin:0;font-size:15px;color:#6c757d;">Houve um login na sua conta Carteira Digital.</p>
      </td>
    </tr>
  </table>

  {{-- Saudação --}}
  <p style="margin:0 0 20px;font-size:15px;color:#495057;line-height:1.6;">
    Olá, <strong>{{ $user->name }}</strong>!
  </p>

  {{-- Caixa de detalhes --}}
  <table width="100%" cellpadding="0" cellspacing="0" border="0"
         style="background-color:#f8f9fa;border-radius:8px;border:1px solid #dee2e6;margin-bottom:24px;">
    <tr>
      <td style="padding:20px 24px;">
        <p style="margin:0 0 12px;font-size:13px;font-weight:600;color:#6c757d;text-transform:uppercase;letter-spacing:0.5px;">
          Detalhes do acesso
        </p>

        <table width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr>
            <td style="padding:6px 0;font-size:14px;color:#495057;width:40%;font-weight:600;">Data e hora</td>
            <td style="padding:6px 0;font-size:14px;color:#212529;">{{ $loginAt }}</td>
          </tr>
          <tr>
            <td style="padding:6px 0;font-size:14px;color:#495057;font-weight:600;border-top:1px solid #dee2e6;">Endereço IP</td>
            <td style="padding:6px 0;font-size:14px;color:#212529;border-top:1px solid #dee2e6;">{{ $ipAddress ?: 'Não identificado' }}</td>
          </tr>
          <tr>
            <td style="padding:6px 0;font-size:14px;color:#495057;font-weight:600;border-top:1px solid #dee2e6;">Dispositivo</td>
            <td style="padding:6px 0;font-size:14px;color:#212529;border-top:1px solid #dee2e6;word-break:break-all;">
              {{ Str::limit($userAgent ?: 'Não identificado', 80) }}
            </td>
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
          ⚠️ <strong>Não foi você?</strong> Se este acesso não foi autorizado por você,
          altere imediatamente sua senha e entre em contato com nosso suporte.
        </p>
      </td>
    </tr>
  </table>

  <p style="margin:0;font-size:14px;color:#6c757d;line-height:1.6;">
    Se você realizou este acesso, nenhuma ação é necessária.
  </p>

@endsection
