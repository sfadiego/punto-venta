<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/** Filtros del análisis de ventas por día de la semana; lo comparten el panel del cliente y el de SuperAdmin. */
class SalesByWeekdayRequest extends FormRequest
{
    private const DATE_FORMAT = 'Y-m-d';

    private const MAX_RANGE_DAYS = 366;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'from' => ['required', 'date_format:'.self::DATE_FORMAT],
            'to' => [
                'required',
                'date_format:'.self::DATE_FORMAT,
                'after_or_equal:from',
                // Solo se mide el rango si ambas fechas son válidas; si no, sus propias reglas ya fallaron.
                function (string $attribute, mixed $value, Closure $fail) {
                    $from = $this->parseDate($this->input('from'));
                    $to = $this->parseDate($value);

                    if ($from && $to && $from->diffInDays($to) + 1 > self::MAX_RANGE_DAYS) {
                        $fail('El rango no puede superar '.self::MAX_RANGE_DAYS.' días.');
                    }
                },
            ],
            // El acceso a la sucursal lo decide cada controlador: depende de quién consulta.
            'branch_id' => ['nullable', 'integer'],
        ];
    }

    private function parseDate(mixed $date): ?CarbonImmutable
    {
        // Carbon lanza excepción con formatos inválidos; el date_format de arriba ya reporta ese error.
        if (! is_string($date) || ! CarbonImmutable::canBeCreatedFromFormat($date, '!'.self::DATE_FORMAT)) {
            return null;
        }

        return CarbonImmutable::createFromFormat('!'.self::DATE_FORMAT, $date);
    }
}
