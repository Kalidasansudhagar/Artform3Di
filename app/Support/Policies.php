<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Policy pages (footer). Text is edited in Admin → Settings → Policy pages;
 * until then the drafts below are shown. Drafts describe how this website
 * works and should be reviewed by the business before launch.
 *
 * Formatting: Markdown (## headings, - bullet lists, blank line between paragraphs).
 */
class Policies
{
    public const PAGES = [
        'privacy' => ['slug' => 'privacy-policy', 'title' => 'Privacy Policy'],
        'terms' => ['slug' => 'terms-and-conditions', 'title' => 'Terms & Conditions'],
        'shipping' => ['slug' => 'shipping-delivery-policy', 'title' => 'Shipping & Delivery Policy'],
        'refund' => ['slug' => 'cancellation-refund-policy', 'title' => 'Cancellation & Refund Policy'],
    ];

    public static function bySlug(string $slug): ?string
    {
        return collect(self::PAGES)->search(fn ($p) => $p['slug'] === $slug) ?: null;
    }

    public static function text(string $key): string
    {
        return config("artform.policy.{$key}") ?: self::draft($key);
    }

    public static function html(string $key): string
    {
        return Str::markdown(self::text($key), ['html_input' => 'escape', 'allow_unsafe_links' => false]);
    }

    public static function draft(string $key): string
    {
        $email = config('artform.contact.email') ?: 'artform3di@gmail.com';
        $phone = config('artform.contact.phone') ?: '+91 6381298393';
        $address = config('artform.contact.address') ?: 'Sholinganallur, Chennai, Tamil Nadu, India';

        return match ($key) {
            'privacy' => <<<MD
Artform 3Di ("we", "us") respects your privacy. This policy explains what information we collect through artform3di.com and how we use it.

## Information we collect

- **Contact and enquiry details** — your name, company, email, phone/WhatsApp number, project description and any files you upload with an enquiry.
- **Account details** — your name, email, phone number, delivery address and a securely encrypted password.
- **Order details** — the products you order, delivery address and order history.
- **Payment details** — online payments are processed by Razorpay. We do not see or store your card, UPI or bank details; we only receive the payment status and reference.
- **Website usage** — basic analytics (such as pages visited and device type) if analytics are enabled.

## How we use your information

- To reply to enquiries, prepare quotations and deliver projects.
- To process, deliver and support your orders, and to send order and payment updates.
- To keep your account working and secure.
- To improve our website and services.

We do not sell your personal information. We share it only with service providers who help us run the business (for example payment processing, courier delivery and email), and where required by law.

## Uploaded files

Files you upload (drawings, images, CAD files) are stored privately and used only to review and complete your project. Please tell us if a design is confidential.

## Your choices

You can update your account details at any time from My Account, or contact us to correct or delete your information.

## Contact

Email: {$email} · Phone/WhatsApp: {$phone}
Address: {$address}
MD,
            'terms' => <<<MD
These terms apply to your use of artform3di.com and to orders and services provided by Artform 3Di.

## Products and services

- Products are 3D printed to order. Because of the layer-by-layer process, small variations in surface texture, colour and finish are normal and are not defects.
- Product images are representative. Sizes, colours and materials are as selected at checkout or confirmed in your quotation.
- Custom work — CAD design, prototyping, reverse engineering, custom manufacturing and corporate orders — is carried out against a written quotation that confirms scope, material, quantity, lead time and price.

## Orders and pricing

- Prices are shown in Indian Rupees (₹). Shipping charges, where applicable, are shown at checkout.
- An order is accepted once it is confirmed by us. We may cancel an order (with a full refund of any payment) if a product cannot be produced or delivered.
- Online payments are processed securely by Razorpay.

## Customer files and designs

- You confirm that you have the right to use any design, logo, image or file you send us.
- We do not reproduce copyrighted or trademarked designs without permission.
- Reproduced or reverse-engineered parts are not certified or OEM-equivalent. Safety-critical parts require your own engineering validation.

## Liability

Our liability for any order is limited to the amount paid for that order. We are not responsible for misuse of products or for use beyond their intended application.

## Governing law

These terms are governed by the laws of India, with jurisdiction in Chennai, Tamil Nadu.

## Contact

Email: {$email} · Phone/WhatsApp: {$phone}
MD,
            'shipping' => <<<MD
## Where we deliver

We deliver across India. You can also arrange collection from our studio in Sholinganallur, Chennai — please contact us first.

## Dispatch times

- Products are printed to order. The delivery estimate shown on the product page and at checkout is a guide and is confirmed with your order.
- Custom and bulk orders are dispatched according to the timeline agreed in the quotation.

## Shipping charges

Shipping charges, if any, are shown at checkout before you pay.

## Tracking and updates

You can follow your order status in My Account. We will share courier details once the order is dispatched.

## Damaged or incorrect deliveries

If a parcel arrives damaged or the item is incorrect, contact us within 48 hours of delivery with photos of the packaging and product, and we will arrange a replacement or refund.

## Contact

Email: {$email} · Phone/WhatsApp: {$phone}
MD,
            'refund' => <<<MD
## Cancelling an order

- You can request cancellation from **My Account → Orders** while the order is *Pending* or *Confirmed* — before printing starts.
- Once an order is in production (*Printing*), it cannot normally be cancelled because it is made to order.
- Custom, personalised and quotation-based orders cannot be cancelled after design approval or production has started.

## Refunds

- Approved cancellations of prepaid orders are refunded in full to the original payment method through Razorpay.
- Refunds usually reach your account within 5–7 working days after processing, depending on your bank.
- Cash on delivery orders cancelled before dispatch have nothing to refund.

## Damaged, defective or incorrect items

Contact us within 48 hours of delivery with photos. After review we will replace the item or issue a refund.

## Not eligible for refund

- Normal variations of the 3D printing process (layer lines, slight colour or texture differences).
- Custom or personalised products made to an approved design, unless they are damaged or defective.
- Damage caused by misuse after delivery.

## Contact

Email: {$email} · Phone/WhatsApp: {$phone}
MD,
            default => '',
        };
    }
}
