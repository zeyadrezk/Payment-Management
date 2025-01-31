<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\Currency;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProcessPaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Order;
use App\Models\Payment;
use App\Service\ApiResponse;
use App\Service\Payment\PaymentService;
use Exception;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService
    ) {}

    public function processPayment(ProcessPaymentRequest $request): JsonResponse
    {
        try {
            $order = Order::findOrFail($request->validated('order_id'));

            if ($this->canProcessPayment($order) instanceof JsonResponse) {
                return $this->canProcessPayment($order);
            }

            $payment = $this->paymentService->processOrderPayment(
                $order,
                $request->validated('payment_gateway'),
                $request->validated('payment_method'),
                $request->validated('currency', Currency::EGP->value),
                $request->validated('payment_details', [])
            );

            return ApiResponse::success(
                PaymentResource::make($payment),
                'Payment processed successfully',
                Response::HTTP_CREATED
            );
        } catch (Exception $e) {
            return ApiResponse::error($e->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function index(): JsonResponse
    {
        $payments = Payment::query()
            ->whereHas('order', fn (Builder $query) => $query->where('user_id', auth()->id()))
            ->when(request('order_id'), fn (Builder $query, $orderId) => $query->where('order_id', $orderId))
            ->with(['order', 'transactions'])
            ->latest()
            ->paginate(15);

        return ApiResponse::success(PaymentResource::collection($payments));
    }

    public function show($id): JsonResponse
    {
        try {
            $payment = Payment::query()
                ->whereHas('order', fn (Builder $query) => $query->where('user_id', auth()->id()))
                ->with(['order', 'transactions'])
                ->findOrFail($id);

            return ApiResponse::success(PaymentResource::make($payment));
        } catch (Exception $e) {
            return ApiResponse::error('Payment not found', Response::HTTP_NOT_FOUND);
        }
    }

    public function getOrderPayments($orderId): JsonResponse
    {
        try {
            $order = Order::findOrFail($orderId);

            if ($this->canViewOrder($order) instanceof JsonResponse) {
                return $this->canViewOrder($order);
            }

            $payments = $order->payments()
                ->with(['transactions'])
                ->latest()
                ->get();

            return ApiResponse::success(PaymentResource::collection($payments));
        } catch (Exception $e) {
            return ApiResponse::error('Order not found', Response::HTTP_NOT_FOUND);
        }
    }

    private function canViewOrder(Order $order): ?JsonResponse
    {
        if ($order->user_id !== auth()->id()) {
            return ApiResponse::error(
                'This action is unauthorized.',
                Response::HTTP_FORBIDDEN
            );
        }

        return null;
    }

    private function canProcessPayment(Order $order): ?JsonResponse
    {
        if ($this->canViewOrder($order) instanceof JsonResponse) {
            return $this->canViewOrder($order);
        }

        if ($order->status != OrderStatus::CONFIRMED) {
            return ApiResponse::error(
                'Canot process this payment.',
                Response::HTTP_FORBIDDEN
            );
        }

        return null;
    }
}
