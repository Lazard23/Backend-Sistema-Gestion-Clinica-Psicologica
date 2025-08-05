<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Código OTP</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f4f4f4; padding: 20px;">
    <div style="max-width: 500px; background: #ffffff; padding: 20px; border-radius: 8px; margin: auto; text-align: center;">
        <h2 style="color: #333;">Verificación en dos pasos</h2>
        <p style="font-size: 16px; color: #555;">
            Tu código de verificación es:
        </p>
        <h1 style="color: #2c7be5; font-size: 36px; letter-spacing: 4px;">{{ $otp }}</h1>
        <p style="font-size: 14px; color: #777;">
            Este código expirará en 5 minutos.
        </p>
    </div>
</body>
</html>
