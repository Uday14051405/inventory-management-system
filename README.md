# Inventory Management System REST API

A highly optimized, production-ready, and secure REST API for a modern Inventory Management System built on Laravel 11. Implemented with clean architecture, robust Role-Based Access Control (RBAC), database transaction consistency, N+1 query prevention, and fully versioned rate-limited endpoints.

---

## 🚀 Key Features

*   **Laravel 11 & MySQL**: Configured with a clean, high-performance modern database and framework stack.
*   **API Versioning & Route Grouping**: Fully versioned routing under the `/api/v1/` namespace, with seamless unversioned `/api/` fallback for backward compatibility.
*   **Rate Limiting**: Integrated Sanctum request throttling limits of 60 requests per minute per authenticated user (or IP address fallback).
*   **Role-Based Access Control (RBAC)**: Securely protected by granular role configurations (`admin`, `manager`, `staff`) across all models and actions.
*   **Global Exception Handling**: Structured, consistent JSON response shapes returned dynamically for `ValidationException`, `ModelNotFoundException`, `NotFoundHttpException`, `ThrottleRequestsException`, `AuthorizationException`, and system-wide exceptions.
*   **Clean Repository-Service Pattern**: Business transactions and query layers kept clean and isolated from HTTP Controller boundaries.
*   **Preventing N+1 Queries**: Explicit Eloquent Eager Loading implemented on index listing collections and details methods to optimize performance.
*   **Database Transactions**: Operations that touch multiple models (stock logs, PO completions, sales fulfillments) are isolated inside DB transaction closures, ensuring database integrity.
*   **Structured System Logging**: Every critical stock mutation, purchase transaction, or sales order state change is meticulously logged using JSON contexts.

---

## 🔑 Role Permission Matrix

| Action / Module | Admin | Manager | Staff |
| :--- | :---: | :---: | :---: |
| **User/Access Management** | ✅ | ❌ | ❌ |
| **Catalog (Category, Product, Supplier) - View** | ✅ | ✅ | ✅ |
| **Catalog - Create / Update** | ✅ | ✅ | ❌ |
| **Catalog - Delete / Restore** | ✅ | ❌ | ❌ |
| **Stock Management (Add / Reduce / History)** | ✅ | ✅ | ✅ |
| **Purchase Orders - View / Create / Update** | ✅ | ✅ | ❌ |
| **Purchase Orders - Delete** | ✅ | ❌ | ❌ |
| **Sales Orders - View / Create / Update** | ✅ | ✅ | ✅ |
| **Sales Orders - Delete** | ✅ | ❌ | ❌ |

---

## 🛠️ Installation & Setup

1.  **Clone the project** and navigate into the workspace directory:
    ```bash
    cd inventory-management-system
    ```

2.  **Install dependencies**:
    ```bash
    composer install
    ```

3.  **Setup environment configuration**:
    Configure `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` inside your `.env` file.

4.  **Generate app key & run migrations & seeders**:
    ```bash
    php artisan key:generate
    ```
    To clear existing schemas and populate the high-integrity demo data along with large-scale factory-seeded tables:
    ```bash
    php artisan migrate:fresh --seed
    ```

5.  **Run the local development server**:
    ```bash
    php artisan serve
    ```

---

## 👤 Seeded Accounts (for testing)

All default seeded accounts have the password `password`.

*   **Admin**: `admin@inventory.com`
*   **Manager**: `manager@inventory.com`
*   **Staff**: `staff@inventory.com`

---

## 🧪 Testing

We have built a comprehensive feature test suite containing 28 feature tests and 197 assertions covering auth flows, catalogs, transactions, policies, exception structures, and rate limits. To run the tests:
```bash
php artisan test
```

---

## 🗺️ API Routes & Endpoints

All data payloads are returned in a standard envelope format:
```json
{
  "success": true,
  "message": "Resource retrieved successfully",
  "data": { ... },
  "errors": null
}
```

*Note: All endpoints are accessible both under `/api/v1/...` (Rate Limited & Versioned) and `/api/...` (Legacy compatibility).*

### Authentication & Profile (Public & Protected)
*   `POST /api/v1/register` - Register a new account.
*   `POST /api/v1/login` - Authenticate and obtain a Sanctum bearer token.
*   `GET /api/v1/me` - Retrieve current authenticated profile details.
*   `POST /api/v1/logout` - Revoke current session token.
*   `PUT /api/v1/change-password` - Update password securely.

### Category Module CRUD
*   `GET /api/v1/categories` - List categories with sorting, filtering, and pagination.
*   `POST /api/v1/categories` - Create a new category (Admin/Manager).
*   `GET /api/v1/categories/{id}` - View category details.
*   `PUT /api/v1/categories/{id}` - Update category details (Admin/Manager).
*   `DELETE /api/v1/categories/{id}` - Soft-delete category (Admin only).

### Product Module CRUD
*   `GET /api/v1/products` - List products with filter/search parameters.
    *   *Filters*: `category_id`, `supplier_id`, `low_stock=true/false`, `search={term}`, `trashed=only/with`
    *   *Sorting*: `sort_by={price/quantity/created_at}`, `sort_order={asc/desc}`
*   `POST /api/v1/products` - Create product (Admin/Manager).
*   `GET /api/v1/products/{id}` - View product details (Eager loaded).
*   `PUT /api/v1/products/{id}` - Update product details (Admin/Manager).
*   `DELETE /api/v1/products/{id}` - Soft-delete product (Admin only).
*   `POST /api/v1/products/{id}/restore` - Restore a soft-deleted product (Admin/Manager).

### Supplier Module CRUD
*   `GET /api/v1/suppliers` - List suppliers with sorting, filtering, and pagination.
*   `POST /api/v1/suppliers` - Create supplier (Admin/Manager).
*   `GET /api/v1/suppliers/{id}` - View supplier details.
*   `PUT /api/v1/suppliers/{id}` - Update supplier details (Admin/Manager).
*   `DELETE /api/v1/suppliers/{id}` - Soft-delete supplier (Admin only).
*   `POST /api/v1/suppliers/{id}/restore` - Restore a soft-deleted supplier (Admin/Manager).

### Stock Management Module
*   `POST /api/v1/stock/add` - Manually add stock to a product and log the history entry.
    *   *Body*: `{ "product_id": 1, "quantity": 10, "remarks": "Restocking" }`
*   `POST /api/v1/stock/reduce` - Manually reduce stock of a product and log the history entry.
    *   *Body*: `{ "product_id": 1, "quantity": 5, "remarks": "Defective product" }`
*   `GET /api/v1/stock/history` - View transaction audit history logs (Paginated and filtered).

### Purchase Orders Module
*   `GET /api/v1/purchase-orders` - List purchase orders (Paginated).
*   `POST /api/v1/purchase-orders` - Draft a purchase order.
    *   *Body*: `{ "supplier_id": 1, "purchase_date": "2026-05-20", "notes": "notes", "items": [{ "product_id": 1, "quantity": 10, "price": 40.00 }] }`
*   `GET /api/v1/purchase-orders/{id}` - View purchase order and items (Eager loaded).
*   `PUT /api/v1/purchase-orders/{id}` - Update purchase order properties, items, or status (`pending`, `ordered`, `completed`, `cancelled`).
    *   *Note*: Transitioning to `completed` automatically increases product stocks. Completed or cancelled purchase orders become immutable.
*   `DELETE /api/v1/purchase-orders/{id}` - Delete a draft purchase order (Admin only).

### Sales Orders Module
*   `GET /api/v1/sales-orders` - List sales orders (Paginated).
*   `POST /api/v1/sales-orders` - Create sales order.
    *   *Body*: `{ "customer_name": "Name", "order_date": "2026-05-20", "notes": "notes", "items": [{ "product_id": 1, "quantity": 2, "price": 100.00 }] }`
*   `GET /api/v1/sales-orders/{id}` - View sales order details and items.
*   `PUT /api/v1/sales-orders/{id}` - Update sales order details or status (`pending`, `completed`, `cancelled`).
    *   *Note*: Transitioning to `completed` validates availability and automatically reduces product inventory. Completed or cancelled sales orders become immutable.
*   `DELETE /api/v1/sales-orders/{id}` - Delete a sales order (Admin only).
