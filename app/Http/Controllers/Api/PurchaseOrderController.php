<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PurchaseOrder\StorePurchaseOrderRequest;
use App\Http\Requests\PurchaseOrder\UpdatePurchaseOrderRequest;
use App\Http\Resources\PurchaseOrderResource;
use App\Models\PurchaseOrder;
use App\Repositories\PurchaseOrderRepositoryInterface;
use App\Services\PurchaseOrderService;
use App\Traits\HttpResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use OpenApi\Attributes as OA;

class PurchaseOrderController extends Controller
{
    use HttpResponses;

    protected PurchaseOrderRepositoryInterface $purchaseOrderRepo;
    protected PurchaseOrderService $purchaseOrderService;

    public function __construct(
        PurchaseOrderRepositoryInterface $purchaseOrderRepo,
        PurchaseOrderService $purchaseOrderService
    ) {
        $this->purchaseOrderRepo = $purchaseOrderRepo;
        $this->purchaseOrderService = $purchaseOrderService;
    }

    #[OA\Get(
        path: "/purchase-orders",
        summary: "Display a listing of purchase orders",
        tags: ["Purchase Orders"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\QueryParameter(name: "supplier_id", description: "Filter by Supplier ID", required: false, schema: new OA\Schema(type: "integer")),
            new OA\QueryParameter(name: "status", description: "Filter by purchase order status", required: false, schema: new OA\Schema(type: "string", enum: ["pending", "ordered", "completed", "cancelled"])),
            new OA\QueryParameter(name: "order_number", description: "Filter by Order Number (exact or partial)", required: false, schema: new OA\Schema(type: "string")),
            new OA\QueryParameter(name: "per_page", description: "Items per page", required: false, schema: new OA\Schema(type: "integer", default: 15)),
            new OA\QueryParameter(name: "page", description: "Page number", required: false, schema: new OA\Schema(type: "integer", default: 1))
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Purchase orders retrieved successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Purchase orders retrieved successfully"),
                        new OA\Property(property: "data", type: "array", items: new OA\Items(
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "supplier_id", type: "integer", example: 3),
                                new OA\Property(property: "user_id", type: "integer", example: 1),
                                new OA\Property(property: "order_number", type: "string", example: "PO-20260520-0001"),
                                new OA\Property(property: "purchase_date", type: "string", format: "date", example: "2026-05-20"),
                                new OA\Property(property: "status", type: "string", example: "pending"),
                                new OA\Property(property: "total_amount", type: "string", example: "17500.00"),
                                new OA\Property(property: "notes", type: "string", example: "Urgent purchase of processors"),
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
        Gate::authorize('viewAny', PurchaseOrder::class);

        $filters = $request->only(['supplier_id', 'status', 'order_number']);
        $perPage = $request->query('per_page', 15);

        $orders = $this->purchaseOrderRepo->filterAndPaginate($filters, $perPage);

        return $this->successResponse(PurchaseOrderResource::collection($orders), 'Purchase orders retrieved successfully');
    }

    #[OA\Post(
        path: "/purchase-orders",
        summary: "Store a newly created purchase order",
        description: "Creates a purchase order along with its items in a single transaction. Total amount is calculated automatically.",
        tags: ["Purchase Orders"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["supplier_id", "purchase_date", "items"],
                properties: [
                    new OA\Property(property: "supplier_id", type: "integer", example: 3),
                    new OA\Property(property: "purchase_date", type: "string", format: "date", example: "2026-05-20"),
                    new OA\Property(property: "status", type: "string", enum: ["pending", "ordered", "completed", "cancelled"], default: "pending", example: "pending"),
                    new OA\Property(property: "notes", type: "string", nullable: true, example: "Urgent purchase of processors"),
                    new OA\Property(property: "items", type: "array", minItems: 1, items: new OA\Items(
                        required: ["product_id", "quantity", "price"],
                        properties: [
                            new OA\Property(property: "product_id", type: "integer", example: 5),
                            new OA\Property(property: "quantity", type: "integer", minimum: 1, example: 50),
                            new OA\Property(property: "price", type: "number", format: "float", minimum: 0, example: 350.00)
                        ]
                    ))
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "Purchase order created successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Purchase order created successfully"),
                        new OA\Property(property: "data", type: "object",
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "supplier_id", type: "integer", example: 3),
                                new OA\Property(property: "user_id", type: "integer", example: 1),
                                new OA\Property(property: "order_number", type: "string", example: "PO-20260520-0001"),
                                new OA\Property(property: "purchase_date", type: "string", example: "2026-05-20"),
                                new OA\Property(property: "status", type: "string", example: "pending"),
                                new OA\Property(property: "total_amount", type: "string", example: "17500.00"),
                                new OA\Property(property: "notes", type: "string", example: "Urgent purchase of processors"),
                                new OA\Property(property: "items", type: "array", items: new OA\Items(type: "object"), description: "Nested purchase order items listing"),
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
                description: "Bad Request / Processing Error"
            )
        ]
    )]
    public function store(StorePurchaseOrderRequest $request): JsonResponse
    {
        Gate::authorize('create', PurchaseOrder::class);

        try {
            $purchaseOrder = $this->purchaseOrderService->createPurchaseOrder($request->user()->id, $request->validated());

            return $this->successResponse(
                new PurchaseOrderResource($purchaseOrder),
                'Purchase order created successfully',
                201
            );
        } catch (\Exception $e) {
            return $this->errorResponse(null, $e->getMessage(), 400);
        }
    }

    #[OA\Get(
        path: "/purchase-orders/{id}",
        summary: "Display the specified purchase order",
        tags: ["Purchase Orders"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\PathParameter(name: "id", description: "Purchase Order ID", required: true, schema: new OA\Schema(type: "integer"))
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Purchase order retrieved successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Purchase order retrieved successfully"),
                        new OA\Property(property: "data", type: "object",
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "supplier_id", type: "integer", example: 3),
                                new OA\Property(property: "supplier", type: "object", description: "Supplier relationship info"),
                                new OA\Property(property: "user_id", type: "integer", example: 1),
                                new OA\Property(property: "user", type: "object", description: "Creator user info"),
                                new OA\Property(property: "order_number", type: "string", example: "PO-20260520-0001"),
                                new OA\Property(property: "purchase_date", type: "string", example: "2026-05-20"),
                                new OA\Property(property: "status", type: "string", example: "pending"),
                                new OA\Property(property: "total_amount", type: "string", example: "17500.00"),
                                new OA\Property(property: "notes", type: "string", example: "Urgent purchase of processors"),
                                new OA\Property(property: "items", type: "array", items: new OA\Items(
                                    properties: [
                                        new OA\Property(property: "id", type: "integer", example: 1),
                                        new OA\Property(property: "purchase_order_id", type: "integer", example: 1),
                                        new OA\Property(property: "product_id", type: "integer", example: 5),
                                        new OA\Property(property: "product", type: "object", description: "Associated product details"),
                                        new OA\Property(property: "quantity", type: "integer", example: 50),
                                        new OA\Property(property: "price", type: "string", example: "350.00"),
                                        new OA\Property(property: "total_price", type: "string", example: "17500.00")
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
                description: "Purchase Order Not Found"
            )
        ]
    )]
    public function show(int $id): JsonResponse
    {
        $purchaseOrder = $this->purchaseOrderRepo->findOrFail($id, ['*'], ['supplier', 'user', 'items.product']);

        Gate::authorize('view', $purchaseOrder);

        return $this->successResponse(new PurchaseOrderResource($purchaseOrder), 'Purchase order retrieved successfully');
    }

    #[OA\Put(
        path: "/purchase-orders/{id}",
        summary: "Update the specified purchase order",
        description: "Updates a purchase order and its items in a transaction. When status is transitioned to 'completed', stock levels of all order items are automatically increased.",
        tags: ["Purchase Orders"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\PathParameter(name: "id", description: "Purchase Order ID", required: true, schema: new OA\Schema(type: "integer"))
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "supplier_id", type: "integer", example: 3),
                    new OA\Property(property: "purchase_date", type: "string", format: "date", example: "2026-05-20"),
                    new OA\Property(property: "status", type: "string", enum: ["pending", "ordered", "completed", "cancelled"], example: "completed"),
                    new OA\Property(property: "notes", type: "string", nullable: true, example: "Updated note"),
                    new OA\Property(property: "items", type: "array", items: new OA\Items(
                        required: ["product_id", "quantity", "price"],
                        properties: [
                            new OA\Property(property: "product_id", type: "integer", example: 5),
                            new OA\Property(property: "quantity", type: "integer", minimum: 1, example: 50),
                            new OA\Property(property: "price", type: "number", format: "float", minimum: 0, example: 350.00)
                        ]
                    ))
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Purchase order updated successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Purchase order updated successfully"),
                        new OA\Property(property: "data", type: "object",
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "supplier_id", type: "integer", example: 3),
                                new OA\Property(property: "user_id", type: "integer", example: 1),
                                new OA\Property(property: "order_number", type: "string", example: "PO-20260520-0001"),
                                new OA\Property(property: "purchase_date", type: "string", example: "2026-05-20"),
                                new OA\Property(property: "status", type: "string", example: "completed"),
                                new OA\Property(property: "total_amount", type: "string", example: "17500.00"),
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
                description: "Bad Request / Invalid status mutation (e.g. modifying completed/cancelled orders)"
            ),
            new OA\Response(
                response: 404,
                description: "Purchase Order Not Found"
            )
        ]
    )]
    public function update(UpdatePurchaseOrderRequest $request, int $id): JsonResponse
    {
        $purchaseOrder = $this->purchaseOrderRepo->findOrFail($id);

        Gate::authorize('update', $purchaseOrder);

        try {
            $updatedOrder = $this->purchaseOrderService->updatePurchaseOrder($id, $request->user()->id, $request->validated());

            return $this->successResponse(
                new PurchaseOrderResource($updatedOrder),
                'Purchase order updated successfully'
            );
        } catch (\Exception $e) {
            return $this->errorResponse(null, $e->getMessage(), 400);
        }
    }

    #[OA\Delete(
        path: "/purchase-orders/{id}",
        summary: "Remove the specified purchase order",
        description: "Deletes a purchase order. Note that 'completed' or 'cancelled' purchase orders cannot be deleted.",
        tags: ["Purchase Orders"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\PathParameter(name: "id", description: "Purchase Order ID", required: true, schema: new OA\Schema(type: "integer"))
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Purchase order deleted successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Purchase order deleted successfully"),
                        new OA\Property(property: "data", type: "null"),
                        new OA\Property(property: "errors", type: "null")
                    ]
                )
            ),
            new OA\Response(
                response: 400,
                description: "Bad Request / Cannot delete a completed/cancelled purchase order",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Cannot delete a completed purchase order."),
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
                description: "Purchase Order Not Found"
            )
        ]
    )]
    public function destroy(int $id): JsonResponse
    {
        $purchaseOrder = $this->purchaseOrderRepo->findOrFail($id);

        Gate::authorize('delete', $purchaseOrder);

        if (in_array($purchaseOrder->status, ['completed', 'cancelled'])) {
            return $this->errorResponse(null, "Cannot delete a {$purchaseOrder->status} purchase order.", 400);
        }

        $this->purchaseOrderRepo->delete($id);

        return $this->successResponse(null, 'Purchase order deleted successfully');
    }
}
