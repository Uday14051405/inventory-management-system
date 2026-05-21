<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stock\AddStockRequest;
use App\Http\Requests\Stock\ReduceStockRequest;
use App\Http\Resources\StockHistoryResource;
use App\Repositories\StockHistoryRepositoryInterface;
use App\Services\StockService;
use App\Traits\HttpResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class StockController extends Controller
{
    use HttpResponses;

    protected StockService $stockService;
    protected StockHistoryRepositoryInterface $historyRepo;

    public function __construct(
        StockService $stockService,
        StockHistoryRepositoryInterface $historyRepo
    ) {
        $this->stockService = $stockService;
        $this->historyRepo = $historyRepo;
    }

    #[OA\Get(
        path: "/stock/history",
        summary: "Display a list of stock history logs",
        tags: ["Stock Management"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\QueryParameter(name: "product_id", description: "Filter by Product ID", required: false, schema: new OA\Schema(type: "integer")),
            new OA\QueryParameter(name: "type", description: "Filter by transaction type (IN/OUT)", required: false, schema: new OA\Schema(type: "string", enum: ["IN", "OUT"])),
            new OA\QueryParameter(name: "created_by", description: "Filter by Creator/User ID who adjusted the stock", required: false, schema: new OA\Schema(type: "integer")),
            new OA\QueryParameter(name: "start_date", description: "Filter logs starting from Y-m-d", required: false, schema: new OA\Schema(type: "string", format: "date", example: "2026-05-01")),
            new OA\QueryParameter(name: "end_date", description: "Filter logs up to Y-m-d", required: false, schema: new OA\Schema(type: "string", format: "date", example: "2026-05-31")),
            new OA\QueryParameter(name: "per_page", description: "Items per page", required: false, schema: new OA\Schema(type: "integer", default: 15)),
            new OA\QueryParameter(name: "page", description: "Page number", required: false, schema: new OA\Schema(type: "integer", default: 1))
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Stock history logs retrieved successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Stock history logs retrieved successfully"),
                        new OA\Property(property: "data", type: "array", items: new OA\Items(
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "product_id", type: "integer", example: 5),
                                new OA\Property(property: "quantity", type: "integer", example: 20),
                                new OA\Property(property: "type", type: "string", example: "IN"),
                                new OA\Property(property: "remarks", type: "string", example: "Initial seeding stock"),
                                new OA\Property(property: "created_by", type: "integer", example: 1),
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
    public function history(Request $request): JsonResponse
    {
        $filters = $request->only(['product_id', 'type', 'created_by', 'start_date', 'end_date']);
        $perPage = $request->query('per_page', 15);

        $transactions = $this->historyRepo->filterAndPaginate($filters, $perPage);

        return $this->successResponse(StockHistoryResource::collection($transactions), 'Stock history logs retrieved successfully');
    }

    #[OA\Post(
        path: "/stock/add",
        summary: "Add stock to a product manually",
        tags: ["Stock Management"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["product_id", "quantity"],
                properties: [
                    new OA\Property(property: "product_id", type: "integer", example: 5),
                    new OA\Property(property: "quantity", type: "integer", minimum: 1, example: 50),
                    new OA\Property(property: "remarks", type: "string", example: "Restocking from new shipment")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "Stock added successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Stock added successfully"),
                        new OA\Property(property: "data", type: "object",
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 12),
                                new OA\Property(property: "product_id", type: "integer", example: 5),
                                new OA\Property(property: "quantity", type: "integer", example: 50),
                                new OA\Property(property: "type", type: "string", example: "IN"),
                                new OA\Property(property: "remarks", type: "string", example: "Restocking from new shipment"),
                                new OA\Property(property: "created_by", type: "integer", example: 1),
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
                description: "Bad Request / Processing Error",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Product is inactive and stock cannot be modified."),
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
    public function add(AddStockRequest $request): JsonResponse
    {
        try {
            $history = $this->stockService->addStock(
                $request->product_id,
                $request->quantity,
                $request->user()->id,
                $request->remarks
            );

            return $this->successResponse(
                new StockHistoryResource($history->load(['product', 'creator'])),
                'Stock added successfully',
                201
            );
        } catch (\Exception $e) {
            return $this->errorResponse(null, $e->getMessage(), 400);
        }
    }

    #[OA\Post(
        path: "/stock/reduce",
        summary: "Reduce stock of a product manually",
        description: "Manually reduce product stock. Will fail with HTTP 400 if reduction causes negative stock.",
        tags: ["Stock Management"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["product_id", "quantity"],
                properties: [
                    new OA\Property(property: "product_id", type: "integer", example: 5),
                    new OA\Property(property: "quantity", type: "integer", minimum: 1, example: 5),
                    new OA\Property(property: "remarks", type: "string", example: "Disposing damaged inventory")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "Stock reduced successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Stock reduced successfully"),
                        new OA\Property(property: "data", type: "object",
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 13),
                                new OA\Property(property: "product_id", type: "integer", example: 5),
                                new OA\Property(property: "quantity", type: "integer", example: 5),
                                new OA\Property(property: "type", type: "string", example: "OUT"),
                                new OA\Property(property: "remarks", type: "string", example: "Disposing damaged inventory"),
                                new OA\Property(property: "created_by", type: "integer", example: 1),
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
                description: "Insufficient Stock / Processing Error",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Cannot reduce stock. Insufficient stock available. Current stock: 4"),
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
    public function reduce(ReduceStockRequest $request): JsonResponse
    {
        try {
            $history = $this->stockService->reduceStock(
                $request->product_id,
                $request->quantity,
                $request->user()->id,
                $request->remarks
            );

            return $this->successResponse(
                new StockHistoryResource($history->load(['product', 'creator'])),
                'Stock reduced successfully',
                201
            );
        } catch (\Exception $e) {
            return $this->errorResponse(null, $e->getMessage(), 400);
        }
    }
}
