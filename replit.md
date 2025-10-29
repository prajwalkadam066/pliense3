# Overview

LicenseHub is an enterprise software license management system designed to track, monitor, and manage software licenses efficiently. It offers features like automated expiry notifications, multi-currency cost tracking, client management, and detailed reporting. The system aims to centralize software procurement, renewal cycles, and compliance tracking to streamline operations and enhance regulatory adherence, ultimately improving regulatory adherence and operational efficiency.

# User Preferences

Preferred communication style: Simple, everyday language.

# System Architecture

## Frontend Architecture
- **Framework**: React 18 with TypeScript.
- **Styling**: Tailwind CSS, supporting dark mode and responsive design.
- **State Management**: React Hooks.
- **Routing**: React Router DOM for SPA navigation.
- **Build Tool**: Vite.
- **Component Structure**: Modular, with reusable components.

## Backend Architecture
- **Runtime**: PHP 8.4.10 for native PHP API support.
- **API Design**: RESTful endpoints with CORS support.
- **Authentication**: Session-based authentication using bcrypt for password hashing.
- **Database Driver**: `mysqli` for cPanel MySQL.

## Data Storage Solutions
- **Primary Database**: MySQL (cPanel hosted).
- **Key Tables**: `users`, `license_purchases`, `clients`, `currencies`, `email_notifications`, `notification_settings`, `vendors`, `tools`, `license_allocations`.

## Authentication & Authorization
- **Authentication**: Email/password with bcrypt hashing.
- **Session Management**: Basic session handling.
- **User Roles**: Supports Admin, Accounts, and User roles with CRUD permission controls.

## Notification System Architecture
- **Email Provider**: PHPMailer SMTP with environment-based credentials.
- **Trigger Points**: Configurable days before license expiry (e.g., 45, 30, 15, 7, 5, 1, 0, expired).
- **Delivery Method**: Rich HTML email notifications with urgency-based color coding.
- **Recipients**: Both admin (via `ADMIN_EMAIL` env var) and client email addresses.
- **Automated Scheduler**: Background service runs daily at user-configured time to check and send notifications.
- **Configuration UI**: Web-based settings interface in NotificationCenter for time and notification day configuration.
- **Duplicate Prevention**: Database-backed tracking prevents sending duplicate notifications.
- **Tracking & Logging**: `email_notifications` table logs all sent/failed emails.

## UI/UX Decisions
- **Design Template**: Admin dashboard template.
- **Theming**: Dark mode support via Tailwind CSS.
- **Forms**: Multi-step license form, direct input fields for clients/vendors, comprehensive forms for vendor and client details.
- **Currency Display**: Prioritizes INR display with real-time conversion for non-INR currencies.

## Technical Implementations
- **Cross-platform Compatibility**: `cross-env` for environment variables.
- **Automated Client/Vendor Creation**: License form automatically creates client and vendor records if new.
- **Data Validation**: Robust validation for fields (e.g., GST Number with 15-character alphanumeric format).
- **Dynamic API URL Detection**: Uses `window.location.origin` for dynamic API URL detection, supporting Replit development and cPanel production environments.

# External Dependencies

## Core Services
- **cPanel MySQL Database**: Primary database storage.
- **PHP's `mysqli` extension**: For MySQL database interaction.
- **Resend API**: For sending transactional emails.

## Development & Build Tools
- **Vite**: Frontend build tool and development server.
- **TypeScript**: For static type checking.
- **ESLint**: Code linting.
- **Tailwind CSS**: Utility-first CSS framework.

## Frontend Libraries
- **React Router DOM**: Client-side routing.
- **Recharts**: Data visualization.
- **Lucide React**: Icon library.
- **date-fns**: Date manipulation.

## Backend Dependencies
- **PHPMailer**: For SMTP email sending.
- **Bcrypt**: Password hashing library.