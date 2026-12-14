<?php

namespace App\Services;

use App\Models\Analytic;
use App\Models\Exception as ExceptionRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Throwable;

class ExceptionLogger
{
    private static bool $logging = false;

    public function __construct(
        private readonly AnalyticsTracker $analytics,
    ) {}

    /**
     * Persist an exception record and emit a corresponding analytic event.
     *
     * @param  array<string, mixed>  $context
     */
    public function log(Throwable $exception, array $context = [], ?Request $request = null): ?ExceptionRecord
    {
        if (self::$logging) {
            return null;
        }

        self::$logging = true;

        try {
            $request ??= app()->bound('request') ? request() : null;
            $userId = Auth::user()?->id;

            $record = ExceptionRecord::create([
                'user_id' => $userId,
                'exception_class' => $exception::class,
                'message' => $exception->getMessage(),
                'code' => (string) $exception->getCode(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => Str::limit($exception->getTraceAsString(), 20000, "\n...[truncated]"),
                'url' => $request instanceof Request ? Str::limit($request->fullUrl(), 1024, '') : null,
                'method' => $request instanceof Request ? $request->method() : null,
                'ip_address' => $request instanceof Request ? $request->ip() : null,
                'context' => $context !== [] ? $context : null,
            ]);

            $this->analytics->track(Analytic::KEY_EXCEPTION_OCCURRED, [
                'user_id' => $userId,
                'request' => $request,
                'metadata' => [
                    'exception_id' => $record->id,
                    'exception_class' => $exception::class,
                    'message' => Str::limit($exception->getMessage(), 255),
                ],
            ]);

            return $record;
        } catch (Throwable) {
            return null;
        } finally {
            self::$logging = false;
        }
    }
}
