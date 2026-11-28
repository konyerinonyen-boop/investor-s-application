# Investor agreement system — repository review and edited files

Reviewed branch: `investor-wallet-automation` of `konyerinonyen-boop/investor-s-application`.

## What is already present

- `investment_agreements` migration creates both `investment_agreements` and `investment_agreement_signatures` tables, including uniqueness on agreement + investor.
- Both agreement Eloquent models exist.
- Agreement read/sign controller exists, but its file path and namespace do not match the class imported by `routes/api.php`.
- API routes and local-only Blade test route exist.
- The Blade page now has an explicit Load agreement button and better connection-error output.

## Problems found in the synced branch

1. `app/Http/Controllers/InvestmentAgreementController.php` declares namespace `App\\Http\\Controllers\\Api\\V1`, but `routes/api.php` imports that class as if it lived at `app/Http/Controllers/Api/V1/InvestmentAgreementController.php`. This PSR-4 path mismatch can cause class-not-found. The replacement controller in this bundle uses namespace `App\\Http\\Controllers`; apply `patches/api-routes.patch` to update the import.
2. `InvestmentAgreementRequest::authorize()` throws `InvalidArgumentException` for KYC failure rather than returning authorization false; replacement request corrects this.
3. Signing previously accepted an active agreement by ID without verifying the body hash against `content_hash`; replacement controller verifies hash and binds signatures to the exact body snapshot.
4. `InvestmentService::createEquityInvestment()` currently sets `agreement_id` to null and does not require a signature.
5. `InvestmentPaymentService::initializeInvestmentPayment()` does not verify agreement/signature before wallet debit, holding creation, or ledger write.
6. The existing test page requests the same-origin API. The browser error “actively refused” is server host/port not listening, not an invalid Sanctum token. Keep the Laravel server running and open the test page from that same host/port.

## Apply the bundle

1. Copy `app/Http/Controllers/InvestmentAgreementController.php` and `app/Http/Requests/InvestmentAgreementRequest.php` from this bundle to the same paths in the project, replacing existing files.
2. Replace `resources/views/investment-agreements/test.blade.php` with the bundled Blade file.
3. Apply `patches/api-routes.patch` (change controller import).
4. Apply `patches/investment-service.patch` and `patches/investment-payment-service.patch` carefully to the current service files. The patch inserts the agreement validation and persists the agreement ID; it does not replace unrelated business logic.
5. Do **not** create another signature migration: the migration already present in the branch creates the signature table.
6. Run `php artisan migrate`, `php artisan optimize:clear`, then `php artisan route:list --path=investment-agreements`.

## Test route

Local environment only: `/investment-agreement-test/{roundId}`. The page uses the current page origin for API calls. Use a complete Sanctum plaintext token (not the numeric token ID), and use a running server URL.

## Not yet production-ready

This is not legal review. Before real investments, have counsel approve agreement wording, consent/evidence retention, versioning, investor identity checks, and applicable electronic-signature requirements. Also add feature tests for unsigned investor rejection, hash mismatch, duplicate signing, wrong round, and no wallet debit on agreement failure.
