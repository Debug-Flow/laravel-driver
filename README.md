<p align="center"><a href="https://github.com/Debug-Flow" target="_blank"><img src="https://raw.githubusercontent.com/Debug-Flow/art/refs/heads/main/icon.svg" width="80"></a></p>

# DebugFlow Laravel Driver

Laravel driver for DebugFlow debugging tool.

## Installation

```bash
composer require debugflow/laravel
```

## Configuration

Publish the config file:

```bash
php artisan vendor:publish --tag=debugflow-config
```

Add to your `.env`:

```env
DEBUGFLOW_ENABLED=true
DEBUGFLOW_HOST=localhost
DEBUGFLOW_PORT=23518
DEBUGFLOW_QUERIES=true
DEBUGFLOW_EXCEPTIONS=false
```

## Usage

### Using the Facade

```php
use DebugFlow\Facades\DebugFlow;

DebugFlow::log('Hello from Laravel!');
DebugFlow::dump($user);
DebugFlow::query('SELECT * FROM users', []);
DebugFlow::exception($e);
```

### Using Helper Functions

```php
df('Quick debug');
df($user)->green()->label('User Data');

ray($data)->purple()->tag('api');
```

### Chainable Methods

```php
df($user)
    ->green()
    ->label('User Object')
    ->large()
    ->tag('user', 'important');
```

### Measure Performance

```php
$result = df()->measure('api-call', function() {
    return Http::get('https://api.example.com');
});
```

### Auto-Capturing

Queries are automatically captured when `DEBUGFLOW_QUERIES=true`:

```php
User::where('active', true)->get();
```

## Available Methods

- `log($content)` - Log message
- `dump($content)` - Dump variable
- `query($sql, $bindings, $time)` - Log query
- `exception($exception)` - Log exception
- `measure($name, $callback)` - Measure performance
- `http($request, $response)` - Log HTTP
- `event($name, $payload)` - Log event

## Colors

- `red()`
- `orange()`
- `yellow()`
- `green()`
- `blue()`
- `purple()`
- `gray()`
- `pink()`

## Sizes

- `large()`
- `small()`

## Requirements

- PHP 8.1+
- Laravel 9.0+
