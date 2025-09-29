<p align="center">
  <a href="https://laravel.com" target="_blank">
    <img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo">
  </a>
</p>

<p align="center">
  <a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
  <a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
  <a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
  <a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Backend (Laravel 10)

### Requisitos

- PHP 8.2 instalado
- Composer instalado
- Servidor web con soporte para PHP
- MySQL >=8

### Instalación y ejecución

1. Clona el repositorio y entra en la carpeta backend (ajusta según tu estructura):

```bash
git clone https://github.com/PatriciaFlores1/Backend-clinica.git
cd Backend-clinica
```

2. Instala las dependencias PHP con Composer:

```bash
composer install
```

3. Genera la clave de aplicación Laravel:

```bash
php artisan key:generate
```

4. Configura tu archivo `.env` para la base de datos y otros parámetros (copia de `.env.example` si es necesario):

```bash
cp .env.example .env
# Edita .env con tu configuración preferida
```

5. Generar el JWT_SECRET automáticamente

```bash
php artisan jwt:secret
```

6. Ejecuta las migraciones para crear las tablas en la base de datos:

```bash
php artisan migrate
```

7. Levanta el servidor de desarrollo de Laravel:

```bash
php artisan serve
```

8. Por defecto, la API estará disponible en:

```
http://localhost:8000
```
9. Cuenta para 2FA:

```
Crear una cuenta en: https://mailtrap.io (no es ilimitado)
o puedes usar  https://ethereal.email/  no necesita registro
```
10. Modificar las varibales de entorno del correo:
-> Elegir SMTP
-> Luego en code samples elegir: PHP laravel 9
-> copiar los valores que muestre y pegarlos en las variables del correo correspondiente, ejemplo
```
MAIL_MAILER=smtp
MAIL_HOST=example.smtp.mailtrap.io (sustituir por su host)
MAIL_PORT=2525 (sustituir por el puerto propocionado)
MAIL_USERNAME=miusuariodecorreo (sutituir)
MAIL_PASSWORD=mipasswordecorreo (Sutituir)
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="notificaciones@pruebas.com" (este correo puede ser cualquuiera para entorno dev)
MAIL_FROM_NAME="Sistema de autenticación" (puede cambiar el nombre)
```

11. Instalar laravel excel:

```
composer require maatwebsite/excel
```

---

## Notas finales

- Asegúrate que tus bases de datos estén creadas y configuradas correctamente en `.env`.
- Para producción, configura un servidor web como Apache o Nginx para servir Laravel.
- Para más información, visita la [documentación oficial de Laravel](https://laravel.com/docs).

---

¡Listo! Ahora tienes el backend configurado para desarrollo local.
