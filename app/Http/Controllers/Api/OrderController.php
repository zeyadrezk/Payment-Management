<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Filters\Order\StatusFilter;
use App\Filters\Order\UserFilter;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Service\ApiResponse;
use App\Service\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Pipeline\Pipeline;
use Symfony\Component\HttpFoundation\Response;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService
    ) {}

    public function index(): JsonResponse
    {
        $filters = [
            UserFilter::class,
            StatusFilter::class,
        ];

        $query = app(Pipeline::class)
            ->send(Order::query())
            ->through($filters)
            ->thenReturn();

        $orders = $query
            ->with(['orderItems.product'])
            ->latest()
            ->paginate(15);

        return ApiResponse::success(OrderResource::collection($orders));
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = $this->orderService->createOrder(
            auth()->id(),
            $request->validated('items')
        );

        return ApiResponse::success(
            OrderResource::make($order),
            'Order created successfully',
            Response::HTTP_CREATED
        );
    }

    public function show(Order $order): JsonResponse
    {
        if ($this->canViewOrder($order) instanceof JsonResponse) {
            return $this->canViewOrder($order);
        }

        $order->load(['orderItems.product']);

        return ApiResponse::success(OrderResource::make($order));
    }

    public function update(UpdateOrderRequest $request, Order $order): JsonResponse
    {
        if ($this->canViewOrder($order) instanceof JsonResponse) {
            return $this->canViewOrder($order);
        }

        $updatedOrder = $this->orderService->updateOrder($order, $request->validated());

        return ApiResponse::success(
            OrderResource::make($updatedOrder),
            'Order updated successfully'
        );
    }

    public function destroy(Order $order): JsonResponse
    {
        if ($order->user_id !== auth()->id()) {
            return ApiResponse::error(
                'This action is unauthorized.',
                Response::HTTP_FORBIDDEN
            );
        }

        $this->orderService->deleteOrder($order);

        return ApiResponse::success(message: 'Order deleted successfully');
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
}
