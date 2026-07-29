<?php

namespace App\Services;

use Exception;
use Illuminate\Http\Request;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Logger;

class RegistrationLogService
{
    /** @var Logger */
    private $logger;

    public function __construct()
    {
        $levelName = config('registration_log.level', 'debug');
        $level = Logger::toMonologLevel($levelName);

        $this->logger = new Logger('registration');
        $this->logger->pushHandler(new RotatingFileHandler(
            config('registration_log.path'),
            config('registration_log.days', 30),
            $level
        ));
    }

    /**
     * @param string $event
     * @param array $context
     * @param Request|null $request
     */
    public function info($event, array $context = [], Request $request = null)
    {
        $this->write('info', $event, $context, $request);
    }

    /**
     * @param string $event
     * @param array $context
     * @param Request|null $request
     */
    public function warning($event, array $context = [], Request $request = null)
    {
        $this->write('warning', $event, $context, $request);
    }

    /**
     * @param string $event
     * @param array $context
     * @param Request|null $request
     */
    public function error($event, array $context = [], Request $request = null)
    {
        $this->write('error', $event, $context, $request);
    }

    /**
     * @param Exception $exception
     * @param Request|null $request
     * @param string|null $errorRef
     */
    public function exception(Exception $exception, Request $request = null, $errorRef = null)
    {
        $context = [
            'exception' => get_class($exception),
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
        ];
        if ($errorRef !== null && $errorRef !== '') {
            $context['error_ref'] = $errorRef;
            $context['user_message'] = 'что-то пошло не так под номером '.$errorRef;
        }

        $this->error('http.exception', $context, $request);
    }

    /**
     * @return string
     */
    public function generateErrorReference()
    {
        if (function_exists('random_bytes')) {
            $suffix = strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        } else {
            $suffix = strtoupper(substr(md5(uniqid('', true)), 0, 4));
        }

        return 'REG-'.date('Ymd-His').'-'.$suffix;
    }

    /**
     * @param Exception $exception
     * @param Request $request
     * @param string $errorRef
     */
    public function errorPageShown(Exception $exception, Request $request, $errorRef)
    {
        $this->error('http.error_page', [
            'error_ref' => $errorRef,
            'user_message' => 'что-то пошло не так под номером '.$errorRef,
            'exception' => get_class($exception),
            'exception_message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
        ], $request);
    }

    /**
     * @param Request $request
     * @return array
     */
    public function requestContext(Request $request)
    {
        $znak = $request->input('znak_auto');
        if ((!is_string($znak) || $znak === '') && $request->hasSession()) {
            $znak = $request->session()->getOldInput('znak_auto');
        }
        if (is_string($znak) && $znak !== '') {
            $znak = $this->normalizePlate($znak);
        } else {
            $znak = null;
        }

        $email = $request->input('email_owner');
        if (!$email) {
            $email = $request->input('email_crew');
        }
        if (!$email && $request->hasSession()) {
            $email = $request->session()->getOldInput('email_owner');
            if (!$email) {
                $email = $request->session()->getOldInput('email_crew');
            }
        }

        $phone = $request->input('phone_owner');
        if (!$phone) {
            $phone = $request->input('phone_pilot');
        }
        if (!$phone && $request->hasSession()) {
            $phone = $request->session()->getOldInput('phone_owner');
            if (!$phone) {
                $phone = $request->session()->getOldInput('phone_pilot');
            }
        }

        $name = $request->input('name_owner');
        if (!$name) {
            $name = $request->input('name_pilot');
        }
        if (!$name && $request->hasSession()) {
            $name = $request->session()->getOldInput('name_owner');
            if (!$name) {
                $name = $request->session()->getOldInput('name_pilot');
            }
        }

        $town = $request->input('town_auto');
        if (!$town && $request->hasSession()) {
            $town = $request->session()->getOldInput('town_auto');
        }

        return array_filter([
            'ip' => $request->ip(),
            'method' => $request->method(),
            'path' => $request->path(),
            'url' => $request->fullUrl(),
            'user_agent' => $request->userAgent(),
            'znak_auto' => $znak,
            'email' => is_string($email) ? mb_strtolower(trim($email)) : null,
            'phone' => is_string($phone) ? trim($phone) : null,
            'name' => is_string($name) ? trim($name) : null,
            'town_auto' => $town,
            'rallye' => $request->input('rallye', $request->hasSession() ? $request->session()->getOldInput('rallye') : null),
        ], function ($value) {
            return $value !== null && $value !== '';
        });
    }

    /**
     * @param string $plate
     * @return string
     */
    public function normalizePlate($plate)
    {
        $plate = str_replace(' ', '', (string) $plate);
        $map = [
            'А' => 'A', 'В' => 'B', 'Е' => 'E', 'К' => 'K', 'М' => 'M', 'Н' => 'H',
            'О' => 'O', 'Р' => 'P', 'С' => 'C', 'Т' => 'T', 'У' => 'Y', 'Х' => 'X',
        ];
        $plate = mb_strtoupper($plate, 'UTF-8');
        foreach ($map as $rus => $lat) {
            $plate = str_replace($rus, $lat, $plate);
        }

        return $plate;
    }

    /**
     * @param Request $request
     * @return bool
     */
    public static function isRegistrationRequest(Request $request)
    {
        $path = trim($request->path(), '/');

        if ($path === '' || $path === 'step2' || $path === 'store' || $path === 'congratulations') {
            return true;
        }

        if (strpos($path, 'rally') === 0) {
            return true;
        }

        if (strpos($path, 'photos/') === 0) {
            return true;
        }

        return false;
    }

    /**
     * @param string $level
     * @param string $event
     * @param array $context
     * @param Request|null $request
     */
    private function write($level, $event, array $context, Request $request = null)
    {
        if ($request === null && app()->bound('request')) {
            $request = request();
        }

        $payload = ['event' => $event];
        if ($request instanceof Request) {
            $payload = array_merge($payload, $this->requestContext($request));
        }
        $payload = array_merge($payload, $context);

        $this->logger->{$level}($event, $payload);
    }
}
