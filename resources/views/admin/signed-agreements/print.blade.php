<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>{{ $agreement->title }} - Signed Agreement</title>

    <style>
        @page {
            size: A4;
            margin: 22mm 20mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #eef1f5;
            color: #202b3c;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            line-height: 1.75;
        }

        .toolbar {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            justify-content: center;
            gap: 12px;
            padding: 16px;
            background: #14243a;
        }

        .toolbar button {
            border: 0;
            border-radius: 7px;
            padding: 11px 20px;
            font-weight: 700;
            cursor: pointer;
        }

        .print-button {
            background: #ffffff;
            color: #14243a;
        }

        .close-button {
            background: #263b57;
            color: #ffffff;
        }

        .document {
            width: 210mm;
            min-height: 297mm;
            margin: 30px auto;
            padding: 22mm 20mm;
            background: #ffffff;
            box-shadow: 0 8px 35px rgba(20, 36, 58, .12);
        }

        .brand {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 22px;
            border-bottom: 2px solid #172d49;
        }

        .brand-name {
            color: #172d49;
            font-size: 21px;
            font-weight: 800;
            letter-spacing: 1px;
        }

        .document-label {
            color: #718096;
            font-size: 10px;
            text-align: right;
            text-transform: uppercase;
            letter-spacing: 1.5px;
        }

        .heading {
            margin: 36px 0 25px;
        }

        .heading h1 {
            margin: 0 0 8px;
            color: #172d49;
            font-size: 25px;
            line-height: 1.3;
        }

        .heading p {
            margin: 0;
            color: #718096;
        }

        .metadata {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 30px;
            padding: 18px;
            background: #f5f7fa;
            border: 1px solid #e3e8ef;
            border-radius: 8px;
        }

        .meta-label {
            display: block;
            color: #718096;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .meta-value {
            display: block;
            margin-top: 4px;
            color: #172d49;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .agreement-content {
            color: #273447;
            font-size: 12px;
            line-height: 1.9;
            overflow-wrap: anywhere;
        }

        .agreement-content h1,
        .agreement-content h2,
        .agreement-content h3 {
            color: #172d49;
            margin-top: 24px;
            page-break-after: avoid;
        }

        .agreement-content p {
            margin: 0 0 13px;
        }

        .agreement-content table {
            width: 100%;
            border-collapse: collapse;
        }

        .agreement-content td,
        .agreement-content th {
            border: 1px solid #dce2ea;
            padding: 7px;
        }

        .signature-section {
            margin-top: 45px;
            padding-top: 25px;
            border-top: 1px solid #dce2ea;
            page-break-inside: avoid;
        }

        .signature-section h2 {
            margin: 0 0 8px;
            color: #172d49;
            font-size: 16px;
        }

        .signature-image {
            display: block;
            width: auto;
            max-width: 260px;
            height: auto;
            max-height: 110px;
            margin: 20px 0 8px;
            object-fit: contain;
        }

        .signature-line {
            width: 280px;
            max-width: 100%;
            border-bottom: 1px solid #172d49;
            margin-top: 8px;
        }

        .audit {
            margin-top: 30px;
            padding: 15px;
            background: #f7f8fa;
            border: 1px solid #e3e8ef;
            border-radius: 7px;
            page-break-inside: avoid;
        }

        .audit h3 {
            margin: 0 0 12px;
            color: #172d49;
            font-size: 12px;
        }

        .audit p {
            margin: 5px 0;
            overflow-wrap: anywhere;
        }

        .hash {
            font-family: monospace;
            font-size: 10px;
            overflow-wrap: anywhere;
        }

        .footer {
            margin-top: 45px;
            padding-top: 15px;
            border-top: 1px solid #dce2ea;
            color: #8792a2;
            font-size: 9px;
            text-align: center;
        }

        @media print {
            body {
                background: #ffffff;
            }

            .toolbar {
                display: none !important;
            }

            .document {
                width: auto;
                min-height: auto;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }

            .signature-section,
            .audit {
                break-inside: avoid;
            }

            a {
                color: inherit;
                text-decoration: none;
            }
        }

        @media screen and (max-width: 800px) {
            .document {
                width: 100%;
                margin: 0;
                padding: 25px;
            }

            .metadata {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

    <div class="toolbar">
        <button class="print-button" onclick="window.print()">
            Download / Print PDF
        </button>

        <button class="close-button" onclick="window.close()">
            Close
        </button>
    </div>

    <main class="document">

        <header class="brand">
            <div class="brand-name">
                FADAW EBS
            </div>

            <div class="document-label">
                Investor Relations<br>
                Executed Legal Document
            </div>
        </header>

        <section class="heading">
            <h1>{{ $agreement->title }}</h1>
            <p>
                Official investor agreement · Version {{ $agreement->version }}
            </p>
        </section>

        <section class="metadata">
            <div>
                <span class="meta-label">Investor's legal name</span>
                <span class="meta-value">{{ $signature->signed_name }}</span>
            </div>

            <div>
                <span class="meta-label">Investor email</span>
                <span class="meta-value">
                    {{ $signature->user?->email ?? 'Not available' }}
                </span>
            </div>

            <div>
                <span class="meta-label">Investment category</span>
                <span class="meta-value">
                    {{ \Illuminate\Support\Str::headline($agreement->instrument_type) }}
                </span>
            </div>

            <div>
                <span class="meta-label">Investment reference</span>
                <span class="meta-value">
                    #{{ $agreement->instrument_id }}
                </span>
            </div>

            <div>
                <span class="meta-label">Signing date</span>
                <span class="meta-value">
                    {{ $signature->signed_at?->format('F j, Y') }}
                </span>
            </div>

            <div>
                <span class="meta-label">Signing time</span>
                <span class="meta-value">
                    {{ $signature->signed_at?->format('h:i:s A') }}
                </span>
            </div>
        </section>

        <section class="agreement-content">
            {!! $safeAgreementHtml !!}
        </section>

        <section class="signature-section">
            <h2>Investor's execution and signature</h2>

            <p>
                The investor identified in this document electronically
                executed this agreement using the signature recorded below.
            </p>

            <img
                class="signature-image"
                src="data:image/png;base64,{{ $signatureImage }}"
                alt="Original investor handwritten signature"
            >

            <div class="signature-line"></div>

            <p>
                <strong>{{ $signature->signed_name }}</strong><br>
                Investor
            </p>

            <p>
                Signed on:
                {{ $signature->signed_at?->format('F j, Y \a\t h:i:s A') }}
            </p>
        </section>

        <section class="audit">
            <h3>Document integrity and signing record</h3>

            <p>
                <strong>Integrity check:</strong>
                {{ $hashMatches ? 'Stored agreement hash matches the current agreement hash.' : 'Hash mismatch or unavailable. Manual review required.' }}
            </p>

            <p><strong>Signing record ID:</strong> {{ $signature->id }}</p>

            <p><strong>IP address:</strong> {{ $signature->ip_address ?? 'Not recorded' }}</p>

            <p>
                <strong>Agreement hash:</strong><br>
                <span class="hash">{{ $signature->agreement_hash }}</span>
            </p>
        </section>

        <footer class="footer">
            This document reproduces the agreement and signature evidence
            recorded by the investment platform. Keep it for your records.
            <br>
            Record reference: {{ $signature->id }}
        </footer>

    </main>

</body>
</html>
