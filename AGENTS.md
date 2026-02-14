# AGENTS.md - Coding Guidelines for Backend-clinica

> This document provides guidelines for AI coding agents working on this Laravel 10 Clinic Management API.

## Project Overview

- **Framework**: Laravel 10 (PHP ^8.1)
- **Type**: REST API Backend for Clinic/Hospital Management
- **Auth**: JWT (tymon/jwt-auth) + Spatie Permissions
- **Testing**: PHPUnit 10
- **Code Style**: Laravel Pint (PSR-12/Laravel preset)

---

## Build & Development Commands

```bash
# Setup
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret

# Development
php artisan serve              # Start Laravel dev server on http://localhost:8000
npm run dev                    # Start Vite dev server

# Database
php artisan migrate            # Run migrations
php artisan db:seed            # Run seeders
php artisan migrate:fresh --seed   # Reset & reseed

# Testing
./vendor/bin/phpunit           # Run all tests
./vendor/bin/phpunit --testsuite Unit      # Run unit tests only
./vendor/bin/phpunit --testsuite Feature   # Run feature tests only
./vendor/bin/phpunit tests/Feature/ExampleTest.php   # Run single test file
./vendor/bin/phpunit --filter test_method_name       # Run single test method
php artisan test               # Alternative test command

# Code Quality
./vendor/bin/pint              # Check code style
./vendor/bin/pint --fix        # Fix code style issues

# API Documentation
php artisan scribe:generate    # Generate API docs
```

---

## Code Style Guidelines

### PHP Conventions

- **Indentation**: 4 spaces (no tabs)
- **Line endings**: LF (Unix-style)
- **Charset**: UTF-8
- **File endings**: Always include final newline

### Naming Conventions

```php
// Classes: PascalCase
class PatientController extends Controller {}

// Methods: camelCase
public function getPatientProfile() {}

// Variables: camelCase
$patientId = 123;

// Constants: UPPER_SNAKE_CASE
const MAX_APPOINTMENTS = 10;

// Database tables: snake_case, plural
// patients, appointments, doctor_schedules

// Model properties: snake_case in DB, camelCase in code
protected $fillable = ['first_name', 'last_name'];

// Routes: kebab-case
Route::get('patient-history', [PatientController::class, 'history']);
```

### Imports & Namespaces

```php
<?php

namespace App\Http\Controllers\Admin;

// Group imports: Laravel/Framework first, then Packages, then App
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Http\Resources\PatientResource;

class PatientController extends Controller {}
```

### Type Declarations

```php
// Use type hints for parameters and return types
public function show(int $id): JsonResponse
{
    $patient = Patient::findOrFail($id);
    return response()->json($patient);
}

// Use proper return types for API responses
public function store(Request $request): JsonResponse
public function update(Request $request, int $id): JsonResponse
```

### Error Handling

```php
// Return proper HTTP status codes
return response()->json(['message' => 'Not found'], 404);
return response()->json(['error' => 'Unauthorized'], 401);
return response()->json(['errors' => $validator->errors()], 422);

// Use try-catch for external operations
try {
    $result = $this->externalService->call();
} catch (Exception $e) {
    return response()->json(['error' => $e->getMessage()], 500);
}

// Use Laravel's exception handler for consistency
abort(404, 'Patient not found');
```

---

## Laravel-Specific Guidelines

### Controllers

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    public function index(): JsonResponse
    {
        $patients = Patient::all();
        return response()->json($patients);
    }
}
```

### Models

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Patient extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'phone',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'is_active' => 'boolean',
    ];
}
```

### API Resources

```php
// Always use API Resources for transforming model data
return new PatientResource($patient);
return PatientResource::collection($patients);
```

### Validation

```php
// Extract validation to FormRequest classes for complex rules
// Or use inline validation for simple cases
$validated = $request->validate([
    'name' => 'required|string|max:255',
    'email' => 'required|email|unique:patients',
    'phone' => 'nullable|string|max:20',
]);
```

---

## Testing Guidelines

### Test Structure

```php
<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_patients(): void
    {
        $user = User::factory()->create();
        Patient::factory()->count(5)->create();

        $response = $this->actingAs($user)
                         ->getJson('/api/patients');

        $response->assertStatus(200)
                 ->assertJsonCount(5, 'data');
    }
}
```

### Test Naming

- Use descriptive test names: `test_can_create_patient`, `test_validates_required_fields`
- Group related tests in same class
- Use factories for test data

---

## Security Guidelines

- Always use `$fillable` or `$guarded` in models
- Validate all input using FormRequest or inline validation
- Use middleware for authentication: `auth:api`
- Use Spatie permissions for authorization: `->middleware('role:Admin')`
- Never expose sensitive data in API responses
- Hash passwords using Laravel's default hashing

---

## Architecture

```
app/
  Http/
    Controllers/
      Admin/          # Admin panel controllers
      Appointment/    # Appointment management
      Dashboard/      # KPI and analytics
      Patient/        # Patient management
    Middleware/       # Custom middleware
    Resources/        # API Resources
  Models/             # Eloquent models
  Policies/           # Authorization policies
routes/
  api.php             # API routes (main)
```

---

## Before Committing

1. Run tests: `./vendor/bin/phpunit`
2. Fix code style: `./vendor/bin/pint --fix`
3. Check for debug code (`dd()`, `dump()`, `var_dump()`)
4. Verify API routes work correctly

---

*Generated for Laravel 10 Clinic Management System*
