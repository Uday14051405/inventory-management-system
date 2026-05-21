<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SalesOrder\StoreSalesOrderRequest;
use App\Http\Requests\SalesOrder\UpdateSalesOrderRequest;
use App\Http\Resources\SalesOrderResource;
use App\Models\SalesOrder;
use App\Repositories\SalesOrderRepositoryInterface;
use App\Services\SalesOrderService;
use App\Traits\HttpResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use OpenApi\Attributes as OA;

class SalesOrderController extends Controller
{
    use HttpResponses;

    protected SalesOrderRepositoryInterface $salesOrderRepo;
    protected SalesOrderService $salesOrderService;

    public function __construct(
        SalesOrderRepositoryInterface $salesOrderRepo,
        SalesOrderService $salesOrderService
    ) {
        $this->salesOrderRepo = $salesOrderRepo;
        $this->salesOrderService = $salesOrderService;
    }

    #[OA\Get(
        path: "/sales-orders",
        summary: "Display a listing of sales orders",
        tags: ["Sales Orders"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\QueryParameter(name: "customer_name", description: "Filter by Customer Name (exact or partial)", required: false, schema: new OA\Schema(type: "string")),
            new OA\QueryParameter(name: "status", description: "Filter by sales order status", required: false, schema: new OA\Schema(type: "string", enum: ["pending", "completed", "cancelled"])),
            new OA\QueryParameter(name: "order_number", description: "Filter by Order Number (exact or partial)", required: false, schema: new OA\Schema(type: "string")),
            new OA\QueryParameter(name: "per_page", description: "Items per page", required: false, schema: new OA\Schema(type: "integer", default: 15)),
            new OA\QueryParameter(name: "page", description: "Page number", required: false, schema: new OA\Schema(type: "integer", default: 1))
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Sales orders retrieved successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Sales orders retrieved successfully"),
                        new OA\Property(property: "data", type: "array", items: new OA\Items(
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "user_id", type: "integer", example: 1),
                                new OA\Property(property: "order_number", type: "string", example: "SO-20260520-0001"),
                                new OA\Property(property: "order_date", type: "string", format: "date", example: "2026-05-20"),
                                new OA\Property(property: "customer_name", type: "string", example: "Jane Doe"),
                                new OA\Property(property: "customer_email", type: "string", format: "email", example: "jane@example.com"),
                                new OA\Property(property: "status", type: "string", example: "pending"),
                                new OA\Property(property: "total_amount", type: "string", example: "1250.00"),
                                new OA\Property(property: "notes", type: "string", example: "Customer pickup"),
                                new OA\Property(property: "created_at", type: "string", format: "date-time", example: "2026-05-20T17:58:50Z"),
                                new OA\Property(property: "updated_at", type: "string", format: "date-time", example: "2026-05-20T17:58:50Z")
                            ]
                        )),
                        new OA\Property(property: "errors", type: "null")
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: "Unauthenticated"
            )
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', SalesOrder::class);

        $filters = $request->only(['status', 'order_number', 'customer_name']);
        $perPage = $request->query('per_page', 15);

        $orders = $this->salesOrderRepo->filterAndPaginate($filters, $perPage);

        return $this->successResponse(SalesOrderResource::collection($orders), 'Sales orders retrieved successfully');
    }

    #[OA\Post(
        path: "/sales-orders",
        summary: "Store a newly created sales order",
        description: "Creates a sales order along with its items in a single database transaction. Prevents creation or completed states if any items have insufficient stock.",
        tags: ["Sales Orders"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["customer_name", "order_date", "items"],
                properties: [
                    new OA\Property(property: "customer_name", type: "string", example: "Jane Doe"),
                    new OA\Property(property: "customer_email", type: "string", format: "email", nullable: true, example: "jane@example.com"),
                    new OA\Property(property: "order_date", type: "string", format: "date", example: "2026-05-20"),
                    new OA\Property(property: "status", type: "string", enum: ["pending", "completed", "cancelled"], default: "pending", example: "pending"),
                    new OA\Property(property: "notes", type: "string", nullable: true, example: "Customer pickup"),
                    new OA\Property(property: "items", type: "array", minItems: 1, items: new OA\Items(
                        required: ["product_id", "quantity", "price"],
                        properties: [
                            new OA\Property(property: "product_id", type: "integer", example: 5),
                            new OA\Property(property: "quantity", type: "integer", minimum: 1, example: 2),
                            new OA\Property(property: "price", type: "number", format: "float", minimum: 0, example: 419.99)
                        ]
                    ))
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "Sales order created successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Sales order created successfully"),
                        new OA\Property(property: "data", type: "object",
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "user_id", type: "integer", example: 1),
                                new OA\Property(property: "order_number", type: "string", example: "SO-20260520-0001"),
                                new OA\Property(property: "order_date", type: "string", example: "2026-05-20"),
                                new OA\Property(property: "customer_name", type: "string", example: "Jane Doe"),
                                new OA\Property(property: "customer_email", type: "string", example: "jane@example.com"),
                                new OA\Property(property: "status", type: "string", example: "pending"),
                                new OA\Property(property: "total_amount", type: "string", example: "839.98"),
                                new OA\Property(property: "notes", type: "string", example: "Customer pickup"),
                                new OA\Property(property: "items", type: "array", items: new OA\Items(type: "object"), description: "Nested sales order items listing"),
                                new OA\Property(property: "created_at", type: "string", format: "date-time", example: "2026-05-20T17:58:50Z"),
                                new OA\Property(property: "updated_at", type: "string", format: "date-time", example: "2026-05-20T17:58:50Z")
                            ]
                        ),
                        new OA\Property(property: "errors", type: "null")
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: "Validation Error"
            ),
            new OA\Response(
                response: 400,
                description: "Bad Request / Insufficient stock available to complete order"
            )
        ]
    )]
    public function store(StoreSalesOrderRequest $request): JsonResponse
    {
        Gate::authorize('create', SalesOrder::class);

        try {
            $salesOrder = $this->salesOrderService->createSalesOrder($request->user()->id, $request->validated());

            return $this->successResponse(
                new SalesOrderResource($salesOrder),
                'Sales order created successfully',
                201
            );
        } catch (\Exception $e) {
            return $this->errorResponse(null, $e->getMessage(), 400);
        }
    }

    #[OA\Get(
        path: "/sales-orders/{id}",
        summary: "Display the specified sales order",
        tags: ["Sales Orders"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\PathParameter(name: "id", description: "Sales Order ID", required: true, schema: new OA\Schema(type: "integer"))
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Sales order retrieved successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Sales order retrieved successfully"),
                        new OA\Property(property: "data", type: "object",
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "user_id", type: "integer", example: 1),
                                new OA\Property(property: "user", type: "object", description: "Creator user info"),
                                new OA\Property(property: "order_number", type: "string", example: "SO-20260520-0001"),
                                new OA\Property(property: "order_date", type: "string", example: "2026-05-20"),
                                new OA\Property(property: "customer_name", type: "string", example: "Jane Doe"),
                                new OA\Property(property: "customer_email", type: "string", example: "jane@example.com"),
                                new OA\Property(property: "status", type: "string", example: "pending"),
                                new OA\Property(property: "total_amount", type: "string", example: "839.98"),
                                new OA\Property(property: "notes", type: "string", example: "Customer pickup"),
                                new OA\Property(property: "items", type: "array", items: new OA\Items(
                                    properties: [
                                        new OA\Property(property: "id", type: "integer", example: 1),
                                        new OA\Property(property: "sales_order_id", type: "integer", example: 1),
                                        new OA\Property(property: "product_id", type: "integer", example: 5),
                                        new OA\Property(property: "product", type: "object", description: "Associated product details"),
                                        new OA\Property(property: "quantity", type: "integer", example: 2),
                                        new OA\Property(property: "price", type: "string", example: "419.99"),
                                        new OA\Property(property: "total_price", type: "string", example: "839.98")
                                    ]
                                )),
                                new OA\Property(property: "created_at", type: "string", format: "date-time", example: "2026-05-20T17:58:50Z"),
                                new OA\Property(property: "updated_at", type: "string", format: "date-time", example: "2026-05-20T17:58:50Z")
                            ]
                        ),
                        new OA\Property(property: "errors", type: "null")
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: "Sales Order Not Found"
            )
        ]
    )]
    public function show(int $id): JsonResponse
    {
        $salesOrder = $this->salesOrderRepo->findOrFail($id, ['*'], ['user', 'items.product']);

        Gate::authorize('view', $salesOrder);

        return $this->successResponse(new SalesOrderResource($salesOrder), 'Sales order retrieved successfully');
    }

    #[OA\Put(
        path: "/sales-orders/{id}",
        summary: "Update the specified sales order",
        description: "Updates a sales order and its items in a transaction. When status is transitioned to 'completed', stock levels of all order items are automatically reduced. Fails if requested items have insufficient stock.",
        tags: ["Sales Orders"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\PathParameter(name: "id", description: "Sales Order ID", required: true, schema: new OA\Schema(type: "integer"))
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "customer_name", type: "string", example: "Jane Doe"),
                    new OA\Property(property: "customer_email", type: "string", format: "email", nullable: true, example: "jane@example.com"),
                    new OA\Property(property: "order_date", type: "string", format: "date", example: "2026-05-20"),
                    new OA\Property(property: "status", type: "string", enum: ["pending", "completed", "cancelled"], example: "completed"),
                    new OA\Property(property: "notes", type: "string", nullable: true, example: "Updated note"),
                    new OA\Property(property: "items", type: "array", items: new OA\Items(
                        required: ["product_id", "quantity", "price"],
                        properties: [
                            new OA\Property(property: "product_id", type: "integer", example: 5),
                            new OA\Property(property: "quantity", type: "integer", minimum: 1, example: 2),
                            new OA\Property(property: "price", type: "number", format: "float", minimum: 0, example: 419.99)
                        ]
                    ))
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Sales order updated successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Sales order updated successfully"),
                        new OA\Property(property: "data", type: "object",
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "user_id", type: "integer", example: 1),
                                new OA\Property(property: "order_number", type: "string", example: "SO-20260520-0001"),
                                new OA\Property(property: "order_date", type: "string", example: "2026-05-20"),
                                new OA\Property(property: "customer_name", type: "string", example: "Jane Doe"),
                                new OA\Property(property: "customer_email", type: "string", example: "jane@example.com"),
                                new OA\Property(property: "status", type: "string", example: "completed"),
                                new OA\Property(property: "total_amount", type: "string", example: "839.98"),
                                new OA\Property(property: "notes", type: "string", example: "Updated note"),
                                new OA\Property(property: "created_at", type: "string", format: "date-time", example: "2026-05-20T17:58:50Z"),
                                new OA\Property(property: "updated_at", type: "string", format: "date-time", example: "2026-05-20T17:58:50Z")
                            ]
                        ),
                        new OA\Property(property: "errors", type: "null")
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: "Validation Error"
            ),
            new OA\Response(
                response: 400,
                description: "Bad Request / Insufficient Stock to complete order or modifying completed/cancelled orders"
            ),
            new OA\Response(
                response: 404,
                description: "Sales Order Not Found"
            )
        ]
    )]
    public function update(UpdateSalesOrderRequest $request, int $id): JsonResponse
    {
        $salesOrder = $this->salesOrderRepo->findOrFail($id);

        Gate::authorize('update', $salesOrder);

        try {
            $updatedOrder = $this->salesOrderService->updateSalesOrder($id, $request->user()->id, $request->validated());

            return $this->successResponse(
                new SalesOrderResource($updatedOrder),
                'Sales order updated successfully'
            );
        } catch (\Exception $e) {
            return $this->errorResponse(null, $e->getMessage(), 400);
        }
    }

    #[OA\Delete(
        path: "/sales-orders/{id}",
        summary: "Remove the specified sales order",
        description: "Deletes a sales order. Note that 'completed' or 'cancelled' sales orders cannot be deleted.",
        tags: ["Sales Orders"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\PathParameter(name: "id", description: "Sales Order ID", required: true, schema: new OA\Schema(type: "integer"))
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Sales order deleted successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Sales order deleted successfully"),
                        new OA\Property(property: "data", type: "null"),
                        new OA\Property(property: "errors", type: "null")
                    ]
                )
            ),
            new OA\Response(
                response: 400,
                description: "Bad Request / Cannot delete completed or cancelled orders",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Cannot delete a completed sales order."),
                        new OA\Property(property: "errors", type: "null")
                    ]
                )
            ),
            new OA\Response(
                response: 403,
                description: "Forbidden"
            ),
            new OA\Response(
                response: 404,
                description: "Sales Order Not Found"
            )
        ]
    )]
    public function destroy(int $id): JsonResponse
    {
        $salesOrder = $this->salesOrderRepo->findOrFail($id);

        Gate::authorize('delete', $salesOrder);

        if (in_array($salesOrder->status, ['completed', 'cancelled'])) {
            return $this->errorResponse(null, "Cannot delete a {$salesOrder->status} sales order.", 400);
        }

        $this->salesOrderRepo->delete($id);

        return $this->successResponse(null, 'Sales order deleted successfully');
    }
}
