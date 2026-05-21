<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Repositories\ProductRepositoryInterface;
use App\Traits\HttpResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use OpenApi\Attributes as OA;

class ProductController extends Controller
{
    use HttpResponses;

    protected ProductRepositoryInterface $productRepo;

    public function __construct(ProductRepositoryInterface $productRepo)
    {
        $this->productRepo = $productRepo;
    }

    #[OA\Get(
        path: "/products",
        summary: "Display a listing of products",
        tags: ["Products"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\QueryParameter(name: "category_id", description: "Filter products by Category ID", required: false, schema: new OA\Schema(type: "integer")),
            new OA\QueryParameter(name: "supplier_id", description: "Filter products by Supplier ID", required: false, schema: new OA\Schema(type: "integer")),
            new OA\QueryParameter(name: "low_stock", description: "Filter products whose stock is below or equal to minimum stock (true/false or 1/0)", required: false, schema: new OA\Schema(type: "string", enum: ["true", "false", "1", "0"])),
            new OA\QueryParameter(name: "search", description: "Search by product name or SKU", required: false, schema: new OA\Schema(type: "string")),
            new OA\QueryParameter(name: "sort_by", description: "Sort field", required: false, schema: new OA\Schema(type: "string", default: "created_at")),
            new OA\QueryParameter(name: "sort_order", description: "Sort direction", required: false, schema: new OA\Schema(type: "string", enum: ["asc", "desc"], default: "desc")),
            new OA\QueryParameter(name: "trashed", description: "Include soft-deleted records", required: false, schema: new OA\Schema(type: "string", enum: ["with", "only"])),
            new OA\QueryParameter(name: "per_page", description: "Items per page", required: false, schema: new OA\Schema(type: "integer", default: 15)),
            new OA\QueryParameter(name: "page", description: "Page number", required: false, schema: new OA\Schema(type: "integer", default: 1))
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Products retrieved successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Products retrieved successfully"),
                        new OA\Property(property: "data", type: "array", items: new OA\Items(
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "category_id", type: "integer", example: 2),
                                new OA\Property(property: "supplier_id", type: "integer", example: 3),
                                new OA\Property(property: "product_name", type: "string", example: "Intel Core i7-13700K"),
                                new OA\Property(property: "sku", type: "string", example: "CPU-INTEL-13700K"),
                                new OA\Property(property: "description", type: "string", example: "13th Gen Intel Core desktop processor"),
                                new OA\Property(property: "purchase_price", type: "string", example: "350.00"),
                                new OA\Property(property: "selling_price", type: "string", example: "419.99"),
                                new OA\Property(property: "stock_quantity", type: "integer", example: 50),
                                new OA\Property(property: "minimum_stock", type: "integer", example: 10),
                                new OA\Property(property: "status", type: "string", example: "active"),
                                new OA\Property(property: "is_low_stock", type: "boolean", example: false),
                                new OA\Property(property: "deleted_at", type: "string", format: "date-time", nullable: true, example: null),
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
        Gate::authorize('viewAny', Product::class);

        $filters = $request->only(['category_id', 'supplier_id', 'low_stock', 'search', 'sort_by', 'sort_order', 'trashed']);
        $perPage = $request->query('per_page', 15);

        $products = $this->productRepo->searchAndPaginate($filters, $perPage);

        return $this->successResponse(ProductResource::collection($products), 'Products retrieved successfully');
    }

    #[OA\Post(
        path: "/products",
        summary: "Store a newly created product",
        tags: ["Products"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["category_id", "product_name", "sku", "purchase_price", "selling_price", "status"],
                properties: [
                    new OA\Property(property: "category_id", type: "integer", example: 2),
                    new OA\Property(property: "supplier_id", type: "integer", nullable: true, example: 3),
                    new OA\Property(property: "product_name", type: "string", example: "Intel Core i7-13700K"),
                    new OA\Property(property: "sku", type: "string", description: "Must be a unique SKU across all products", example: "CPU-INTEL-13700K"),
                    new OA\Property(property: "description", type: "string", example: "13th Gen Intel Core desktop processor"),
                    new OA\Property(property: "purchase_price", type: "number", format: "float", minimum: 0, example: 350.00),
                    new OA\Property(property: "selling_price", type: "number", format: "float", minimum: 0, example: 419.99),
                    new OA\Property(property: "stock_quantity", type: "integer", minimum: 0, default: 0, example: 50),
                    new OA\Property(property: "minimum_stock", type: "integer", minimum: 0, default: 0, example: 10),
                    new OA\Property(property: "status", type: "string", enum: ["active", "inactive"], example: "active")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "Product created successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Product created successfully"),
                        new OA\Property(property: "data", type: "object",
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "category_id", type: "integer", example: 2),
                                new OA\Property(property: "supplier_id", type: "integer", example: 3),
                                new OA\Property(property: "product_name", type: "string", example: "Intel Core i7-13700K"),
                                new OA\Property(property: "sku", type: "string", example: "CPU-INTEL-13700K"),
                                new OA\Property(property: "description", type: "string", example: "13th Gen Intel Core desktop processor"),
                                new OA\Property(property: "purchase_price", type: "string", example: "350.00"),
                                new OA\Property(property: "selling_price", type: "string", example: "419.99"),
                                new OA\Property(property: "stock_quantity", type: "integer", example: 50),
                                new OA\Property(property: "minimum_stock", type: "integer", example: 10),
                                new OA\Property(property: "status", type: "string", example: "active"),
                                new OA\Property(property: "is_low_stock", type: "boolean", example: false),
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
                description: "Validation Error",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Validation errors occurred"),
                        new OA\Property(property: "errors", type: "object",
                            properties: [
                                new OA\Property(property: "sku", type: "array", items: new OA\Items(type: "string", example: "The SKU has already been taken.")),
                                new OA\Property(property: "purchase_price", type: "array", items: new OA\Items(type: "string", example: "The purchase price must be at least 0."))
                            ]
                        )
                    ]
                )
            ),
            new OA\Response(
                response: 403,
                description: "Forbidden"
            )
        ]
    )]
    public function store(StoreProductRequest $request): JsonResponse
    {
        Gate::authorize('create', Product::class);

        $product = $this->productRepo->create($request->validated());

        return $this->successResponse(new ProductResource($product->load(['category', 'supplier'])), 'Product created successfully', 201);
    }

    #[OA\Get(
        path: "/products/{id}",
        summary: "Display the specified product with relations",
        tags: ["Products"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\PathParameter(name: "id", description: "Product ID", required: true, schema: new OA\Schema(type: "integer"))
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Product retrieved successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Product retrieved successfully"),
                        new OA\Property(property: "data", type: "object",
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "category_id", type: "integer", example: 2),
                                new OA\Property(property: "category", type: "object", description: "Eager loaded category details"),
                                new OA\Property(property: "supplier_id", type: "integer", example: 3),
                                new OA\Property(property: "supplier", type: "object", description: "Eager loaded supplier details"),
                                new OA\Property(property: "product_name", type: "string", example: "Intel Core i7-13700K"),
                                new OA\Property(property: "sku", type: "string", example: "CPU-INTEL-13700K"),
                                new OA\Property(property: "description", type: "string", example: "13th Gen Intel Core desktop processor"),
                                new OA\Property(property: "purchase_price", type: "string", example: "350.00"),
                                new OA\Property(property: "selling_price", type: "string", example: "419.99"),
                                new OA\Property(property: "stock_quantity", type: "integer", example: 50),
                                new OA\Property(property: "minimum_stock", type: "integer", example: 10),
                                new OA\Property(property: "status", type: "string", example: "active"),
                                new OA\Property(property: "is_low_stock", type: "boolean", example: false),
                                new OA\Property(property: "deleted_at", type: "string", format: "date-time", nullable: true, example: null),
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
                description: "Product Not Found"
            )
        ]
    )]
    public function show(int $id): JsonResponse
    {
        $product = $this->productRepo->findOrFail($id, ['*'], ['category', 'supplier']);

        Gate::authorize('view', $product);

        return $this->successResponse(new ProductResource($product), 'Product retrieved successfully');
    }

    #[OA\Put(
        path: "/products/{id}",
        summary: "Update the specified product",
        tags: ["Products"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\PathParameter(name: "id", description: "Product ID", required: true, schema: new OA\Schema(type: "integer"))
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "category_id", type: "integer", example: 2),
                    new OA\Property(property: "supplier_id", type: "integer", nullable: true, example: 3),
                    new OA\Property(property: "product_name", type: "string", example: "Intel Core i7-13700K Updated"),
                    new OA\Property(property: "sku", type: "string", example: "CPU-INTEL-13700K"),
                    new OA\Property(property: "description", type: "string", example: "Updated description"),
                    new OA\Property(property: "purchase_price", type: "number", format: "float", minimum: 0, example: 345.00),
                    new OA\Property(property: "selling_price", type: "number", format: "float", minimum: 0, example: 409.99),
                    new OA\Property(property: "stock_quantity", type: "integer", minimum: 0, example: 60),
                    new OA\Property(property: "minimum_stock", type: "integer", minimum: 0, example: 15),
                    new OA\Property(property: "status", type: "string", enum: ["active", "inactive"], example: "active")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Product updated successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Product updated successfully"),
                        new OA\Property(property: "data", type: "object",
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "category_id", type: "integer", example: 2),
                                new OA\Property(property: "supplier_id", type: "integer", example: 3),
                                new OA\Property(property: "product_name", type: "string", example: "Intel Core i7-13700K Updated"),
                                new OA\Property(property: "sku", type: "string", example: "CPU-INTEL-13700K"),
                                new OA\Property(property: "description", type: "string", example: "Updated description"),
                                new OA\Property(property: "purchase_price", type: "string", example: "345.00"),
                                new OA\Property(property: "selling_price", type: "string", example: "409.99"),
                                new OA\Property(property: "stock_quantity", type: "integer", example: 60),
                                new OA\Property(property: "minimum_stock", type: "integer", example: 15),
                                new OA\Property(property: "status", type: "string", example: "active"),
                                new OA\Property(property: "is_low_stock", type: "boolean", example: false),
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
                response: 403,
                description: "Forbidden"
            ),
            new OA\Response(
                response: 404,
                description: "Product Not Found"
            )
        ]
    )]
    public function update(UpdateProductRequest $request, int $id): JsonResponse
    {
        $product = $this->productRepo->findOrFail($id);

        Gate::authorize('update', $product);

        $updatedProduct = $this->productRepo->update($id, $request->validated());

        return $this->successResponse(new ProductResource($updatedProduct->load(['category', 'supplier'])), 'Product updated successfully');
    }

    #[OA\Delete(
        path: "/products/{id}",
        summary: "Soft delete the specified product",
        description: "Only users with Admin role can perform this operation.",
        tags: ["Products"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\PathParameter(name: "id", description: "Product ID", required: true, schema: new OA\Schema(type: "integer"))
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Product deleted successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Product deleted successfully"),
                        new OA\Property(property: "data", type: "null"),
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
                description: "Product Not Found"
            )
        ]
    )]
    public function destroy(int $id): JsonResponse
    {
        $product = $this->productRepo->findOrFail($id);

        Gate::authorize('delete', $product);

        $this->productRepo->delete($id);

        return $this->successResponse(null, 'Product deleted successfully');
    }

    #[OA\Post(
        path: "/products/{id}/restore",
        summary: "Restore the specified soft-deleted product",
        tags: ["Products"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\PathParameter(name: "id", description: "Soft-deleted Product ID", required: true, schema: new OA\Schema(type: "integer"))
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Product restored successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Product restored successfully"),
                        new OA\Property(property: "data", type: "object",
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "category_id", type: "integer", example: 2),
                                new OA\Property(property: "supplier_id", type: "integer", example: 3),
                                new OA\Property(property: "product_name", type: "string", example: "Intel Core i7-13700K"),
                                new OA\Property(property: "sku", type: "string", example: "CPU-INTEL-13700K"),
                                new OA\Property(property: "description", type: "string", example: "13th Gen Intel Core desktop processor"),
                                new OA\Property(property: "purchase_price", type: "string", example: "350.00"),
                                new OA\Property(property: "selling_price", type: "string", example: "419.99"),
                                new OA\Property(property: "stock_quantity", type: "integer", example: 50),
                                new OA\Property(property: "minimum_stock", type: "integer", example: 10),
                                new OA\Property(property: "status", type: "string", example: "active"),
                                new OA\Property(property: "is_low_stock", type: "boolean", example: false),
                                new OA\Property(property: "deleted_at", type: "string", format: "date-time", nullable: true, example: null),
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
                description: "Product Not Found in Trashed"
            ),
            new OA\Response(
                response: 403,
                description: "Forbidden"
            )
        ]
    )]
    public function restore(int $id): JsonResponse
    {
        $product = Product::onlyTrashed()->findOrFail($id);

        Gate::authorize('update', $product);

        $product->restore();

        return $this->successResponse(new ProductResource($product->load(['category', 'supplier'])), 'Product restored successfully');
    }
}
