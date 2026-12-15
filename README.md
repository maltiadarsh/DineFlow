# DineFlow 2.0

**A modern restaurant ordering experience built for the Indian market.**

DineFlow is a restaurant commerce platform concept and application focused on making food discovery and ordering simple. Its customer-facing experience brings restaurant menus, food categories, featured dishes, promotional offers, a persistent cart, and multiple sign-in options into one interface.

> **Project note:** The screenshots below show the current customer-facing interface. Some visible content is explicitly marked as demo content. In particular, the cart screenshot shows checkout disabled pending authentication and backend integration. Do not treat the screenshots alone as proof that live order placement, payment processing, delivery tracking, or every production workflow is enabled.

---

## Screenshots

### Customer storefront

The landing page introduces the DineFlow brand, highlights the food-ordering experience, and provides navigation to the menu, about, and contact pages.

![DineFlow homepage hero](docs/screenshots/01-homepage-hero.webp)

### Food categories

Customers can explore food categories such as pizza, burgers, Indian, Chinese, pasta, and desserts.

![DineFlow food categories](docs/screenshots/02-homepage-categories.webp)

### Featured dishes

The menu showcase presents dish images, descriptions, labels, ratings, INR prices, and add-to-cart actions.

![DineFlow featured dishes](docs/screenshots/03-featured-dishes.webp)

### Promotional offers

The deals section displays promotional cards and example coupon codes. The visible offers are labelled as demo offers in the interface.

![DineFlow special deals](docs/screenshots/04-special-deals.webp)

### Shopping cart

The cart view displays selected items, quantities, item prices, subtotal, a displayed delivery fee, and total. The captured screen indicates checkout is not yet enabled until authentication and Laravel backend integration are complete.

![DineFlow shopping cart](docs/screenshots/05-shopping-cart.webp)

### Customer sign-in

The password sign-in screen includes email-or-username and password fields, along with a Google sign-in entry point and a mobile number field for Google verification.

![DineFlow password and Google sign-in](docs/screenshots/06-login-password-google.webp)

### Mobile OTP sign-in

Customers can select the mobile OTP sign-in option and request a sign-in code using their mobile number.

![DineFlow mobile OTP sign-in](docs/screenshots/07-login-mobile-otp.webp)

---

## Features visible in the current interface

- Restaurant-branded landing page and navigation.
- Food category discovery.
- Featured dish cards with descriptions, ratings, and INR prices.
- Add-to-cart controls and cart item quantity controls.
- Cart summary with subtotal, delivery fee, and total.
- Promotional offer cards with example coupon codes.
- Password and mobile OTP sign-in modes.
- Google sign-in entry point with a mobile verification field.

## Product direction

DineFlow is being developed with an India-first restaurant use case in mind, with a focus on independent restaurants and cloud kitchens.

The broader product direction includes:

- Restaurant-owned digital storefronts.
- QR-based menu and ordering experiences.
- Customer accounts with mobile-number verification.
- Restaurant and outlet management.
- Order management and billing workflows.
- An API backend that can also support future mobile clients.

These broader capabilities should be documented as released features only after they are implemented, tested, and available in the deployed application.

## Technology

The project architecture and development notes indicate the following technologies:

| Layer | Technology |
| --- | --- |
| Frontend | React, TypeScript, Vite |
| Styling | Tailwind CSS |
| Routing | React Router |
| Client state | Zustand |
| Backend | PHP, Laravel |
| API | REST |
| Database | MySQL |
| Authentication foundation | Laravel Sanctum and application authentication flows |
| SMS integration direction | Twilio Programmable Messaging |
| Local infrastructure | Docker |

Check the repository's `package.json`, lockfiles, `composer.json`, and environment configuration for the exact versions and enabled services.

## Repository structure

The project is organized around separate frontend, backend, infrastructure, and documentation areas:

```text
DineFlow/
├── backend/             # Laravel API
├── frontend/            # React + TypeScript application
├── infrastructure/     # Local and deployment infrastructure
├── docs/
│   └── screenshots/    # README product screenshots
└── README.md
```

Adjust this tree if the actual repository structure differs.

## Local development

### Prerequisites

- PHP version supported by the backend `composer.json`
- Composer
- Node.js and npm
- MySQL
- Git
- Docker Desktop (optional, for local services)

### Backend

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Configure the database and other required environment values in `.env`, then run:

```bash
php artisan migrate
php artisan serve
```

Only run migrations against the intended local development database. Review migration changes before using any destructive database command.

### Frontend

In another terminal:

```bash
cd frontend
npm install
```

Create the frontend environment file:

```env
VITE_API_BASE_URL=http://localhost:8000/api
```

Start the Vite development server:

```bash
npm run dev
```

Open the local URL printed by Vite, commonly `http://localhost:5173`.

## Environment and secrets

- Keep backend credentials in the backend environment or a secret manager.
- Never commit `.env` files containing real secrets.
- Never expose private API credentials through `VITE_*` frontend variables.
- Configure CORS, cookies, and Sanctum stateful domains for the actual frontend and backend hosts.
- Configure Twilio credentials only in the backend environment if SMS delivery is enabled.

## Testing and release readiness

Before describing DineFlow as production-ready, verify and document:

- Customer registration and all sign-in methods end to end.
- Mobile OTP delivery and verification using the configured SMS provider.
- Authenticated checkout and successful order creation.
- Server-side price, coupon, delivery-fee, and cart validation.
- Restaurant-side order processing.
- Payment integration, if offered.
- Error handling, rate limits, logging, and tenant authorization.
- Database backups, queue workers, and scheduled tasks.
- Responsive behavior and accessibility across supported devices.

Run the checks configured in the repository. For Laravel:

```bash
cd backend
php artisan test
```

For the frontend, use the scripts defined in `frontend/package.json`, for example:

```bash
cd frontend
npm run build
```

## Roadmap

Potential next milestones, subject to the current implementation status:

- Complete and verify authenticated checkout and order placement.
- Connect promotional coupons to backend validation.
- Complete restaurant-side order management.
- Add QR ordering flows.
- Add restaurant and outlet administration.
- Complete POS and offline billing workflows.
- Add operational analytics and reporting.

## Contributing

1. Fork the repository.
2. Create a focused feature branch.
3. Include tests for behavior changes.
4. Run the relevant backend and frontend checks.
5. Submit a pull request describing the change.

## License

Add a license file before accepting external contributions or distributing the project. Without an explicit license, the repository's code is not automatically open for reuse.

---

**DineFlow 2.0 — Bringing restaurant discovery and ordering together.**
