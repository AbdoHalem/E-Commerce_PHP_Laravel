# Repository Guidelines

## Project Structure

This repository is starting a PHP/Laravel e-commerce application. The initial commit contains `README.md` and `.gitignore`. When scaffolding the application, use Laravel's conventional directories: `app/` for application code, `routes/` for route definitions, `resources/` for Blade templates and frontend assets, `database/` for migrations and seeders, and `tests/` for automated tests.

## Build, Test, and Development Commands

Build and test commands become available as the corresponding project files are added. Update `README.md` with the supported PHP and Node versions and local setup steps when adding the scaffold.

- With `composer.json` and `artisan` in place, run `composer install` to install PHP dependencies and `php artisan serve` to start the local development server.
- If the frontend scaffold defines Vite scripts in `package.json`, run `npm install` to install dependencies, `npm run dev` for asset watching, and `npm run build` for production assets.

## Coding Style and Naming

Use four spaces for PHP indentation and follow Laravel conventions. Use PascalCase for classes such as `ProductController` and camelCase for PHP methods such as `showProduct`. Follow the formatter configuration when one is added.

## Testing

Once the Laravel test suite is configured, run it with `php artisan test`. Place HTTP and database behavior tests in `tests/Feature` and isolated logic tests in `tests/Unit`. Use descriptive filenames ending in `Test.php`, such as `ProductCatalogTest.php`. Add tests for changed behavior. A numeric coverage threshold has yet to be established.

## Commits and Pull Requests

Git history starts with `Initial commit`. Use short, action-oriented subjects such as `Add product catalog routes`. In pull requests, summarize the change, record verification steps, and link any related issue. Include screenshots for visible UI changes and call out any migration or configuration steps reviewers need.

## Local Configuration

Keep local credentials in the ignored `.env` file. When adding configuration variables, document them with safe placeholders in `.env.example`.

## Halem Store integration contracts

Read .codex/skills/laravel-enterprise/SKILL.md and docs/PARITY.md. PHP 8.5 strict types, Laravel 13, Pest. Use native framework signatures for inherited properties. All Blade views extend layouts.app and use section content. Render session success/error/warning and validation errors globally.

- User.name (full name), email, password, role string Admin/Customer, isAdmin(). Category.parent_id, parent, children, products. Product.category, orderItems, category_id, name, sku, price decimal:2, stock_quantity, is_active, description, image_url, version integer (increment on all stock/edit writes). Address.user, orders, user_id, country, city, street, zip, is_default. Order.user, shippingAddress, items, user_id, shipping_address_id, order_number, order_date, total_amount, status cast to App\Enums\OrderStatus (int backed 1..5 PascalCase cases in source order, transitions(): array of allowed cases). OrderItem.order, product, order_id, product_id, quantity, unit_price, line_total. UTC timestamps. App\Services\ImageStorageService interface upload(UploadedFile $file): string and delete(string $url): void implemented by LocalImageStorageService and CloudinaryImageStorageService. ImageUploadValidator implements ValidationRule. config('store.image_driver') local/cloudinary, store.cloudinary_url, store.admin_email, store.admin_password, store.admin_name.
- Route name = view for GET. Root catalog.index ($products paginator, $categories, query category_id,q,sort,page), /products/{product} catalog.show ($product). GET login/register views auth.login/auth.register, POST login.store/register.store fields name,email,password,password_confirmation,remember. POST logout. AuthController login/register (GET), authenticate/store (POST login/register), logout. GET /privacy view privacy.
- GET /cart cart.index ($items array of arrays product_id,name,quantity,price,line_total,image_url,stock_quantity and $total). POST /cart/{product} cart.add, PATCH cart.update, DELETE cart.remove (quantity). Session cart keyed by product id with quantity and price. Public. Authenticated addresses resource except show (addresses.index $addresses, addresses.create/edit with $address on edit, return_url=/checkout). GET /checkout checkout.index OrderController@checkout view checkout.index ($items,$total,$addresses), POST checkout.store OrderController@store shipping_address_id. GET orders.index ($orders), orders.show ($order), PATCH orders.cancel. Standard resource methods and parameter names. Cache key catalog.categories.
- /admin admin.dashboard, admin.products and admin.categories resources except show, standard index/create/edit views with plural paginators, singular model on edit, $categories for product forms and $parents for category forms. Fields match DB plus image and hidden version on product edit. admin.orders.index/show ($orders paginator / $order), PATCH admin.orders.status field status. OrderService::transition(Order $order, OrderStatus $status): void owns admin transactions, throws ValidationException on invalid transition. Customer cancellation pending only. Admin agent owns Requests/Admin, Services/Admin and image binding. Customer agent owns other non-image requests/services. Frontend owns all views, public/css and public/js. Orchestrator owns config, dependencies, documentation, public/images and CI.
