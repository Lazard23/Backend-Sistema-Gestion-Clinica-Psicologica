<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Código OTP</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f6f8; font-family: Arial, sans-serif;">

  <div style="max-width:600px; margin:40px auto; background:#ffffff; border-radius:10px; box-shadow:0 4px 10px rgba(0,0,0,0.05); padding:30px; text-align:center;">
      
      <!-- Encabezado -->
      <h2 style="color:#2c7be5; margin-bottom:10px;">🔒 Verificación en dos pasos</h2>
      <p style="color:#555; font-size:16px; margin-top:0;">
          Usa el siguiente código para completar tu inicio de sesión.
      </p>

      <!-- Código OTP -->
      <div style="background:#f4f9ff; border:2px dashed #2c7be5; border-radius:8px; padding:20px; margin:25px 0;">
          <h1 style="color:#2c7be5; font-size:38px; letter-spacing:8px; margin:0; font-weight:bold;">
              {{ $otp }}
          </h1>
      </div>

      <!-- Texto de expiración -->
      <p style="color:#777; font-size:14px; margin-bottom:25px;">
          ⚠️ Este código expirará en <strong>1 minuto</strong>.
      </p>

      <!-- Botón opcional -->
      <a href="#" style="display:inline-block; padding:12px 25px; background:#2c7be5; color:#fff; text-decoration:none; border-radius:6px; font-size:16px; font-weight:bold;">
          Verificar ahora
      </a>

      <!-- Footer -->
      <p style="margin-top:30px; font-size:12px; color:#aaa;">
          Si no solicitaste este código, puedes ignorar este mensaje.
      </p>
  </div>

</body>
</html>

