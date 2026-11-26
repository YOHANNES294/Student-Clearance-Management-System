<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 - Server Error | Global College Clearance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8fafc; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
        .error-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05); max-width: 640px; padding: 2.5rem; text-align: center; }
        .error-code { font-size: 5rem; font-weight: 800; color: #ea580c; line-height: 1; margin-bottom: 1rem; }
        pre { text-align: left; background: #f1f5f9; padding: 1rem; border-radius: 6px; font-size: 0.85rem; max-height: 250px; overflow-y: auto; }
        .btn-primary { background-color: #1e3a8a; border-color: #1e3a8a; }
    </style>
</head>
<body>
    <div class="error-card">
        <div class="error-code">500</div>
        <h3 class="fw-bold mb-2">Internal Server Error</h3>
        <p class="text-muted mb-4"><?= !empty($message) ? $message : 'An unexpected error occurred while processing your request. Please try again later.' ?></p>
        <a href="/" class="btn btn-primary px-4 py-2">Return to Home</a>
    </div>
</body>
</html>
