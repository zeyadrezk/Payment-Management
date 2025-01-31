<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\In;

class ProcessPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, string[]|Enum[]|In[]>
     */
    public function rules(): array
    {
        return [
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'payment_gateway' => ['required', 'string', Rule::in(config('payment.gateways') ? array_keys(config('payment.gateways')) : [])],
            'payment_method' => ['required', 'string', Rule::enum(PaymentMethod::class)],
            'currency' => ['sometimes', 'string', 'size:3'],
            'payment_details' => ['sometimes', 'array'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'order_id.required' => 'Order ID is required',
            'order_id.exists' => 'Order not found',
            'payment_gateway.required' => 'Payment gateway is required',
            'payment_gateway.in' => 'Invalid payment gateway',
            'payment_method.required' => 'Payment method is required',
        ];
    }
}
