<?php
/**
 * RunningTours Nepal — Test Data Storage with Sample Registration
 * This script tests the complete registration flow and data persistence
 */

require_once __DIR__ . '/bootstrap.php';

header('Content-Type: text/html; charset=utf-8');

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RunningTours Nepal — Data Storage Test</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f5f5f5; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; }
        h1 { color: #333; margin-bottom: 20px; }
        .section { background: white; padding: 20px; margin: 15px 0; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .form-group { margin: 15px 0; }
        label { display: block; font-weight: 600; margin-bottom: 5px; color: #333; }
        input, select, textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-family: inherit; }
        input:focus, select:focus, textarea:focus { outline: none; border-color: #c9952a; box-shadow: 0 0 0 3px rgba(201,149,42,0.1); }
        button { padding: 12px 24px; background: #c9952a; color: white; border: none; border-radius: 4px; font-weight: 600; cursor: pointer; }
        button:hover { background: #a67a1f; }
        .result { margin-top: 20px; padding: 15px; border-radius: 4px; }
        .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; }
        .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; }
        .info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f9f9f9; font-weight: 600; }
        code { background: #f0f0f0; padding: 2px 6px; border-radius: 3px; }
    </style>
</head>
<body>

<div class="container">

<h1>🧪 RunningTours Nepal — Data Storage Test</h1>

<div class="section">
    <h2>Test Registration Form</h2>
    <p>Submit a test registration to verify data storage is working correctly.</p>
    
    <form method="POST" id="testForm">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
            <div class="form-group">
                <label for="firstName">First Name *</label>
                <input type="text" id="firstName" name="first_name" value="John" required>
            </div>
            
            <div class="form-group">
                <label for="lastName">Last Name *</label>
                <input type="text" id="lastName" name="last_name" value="Doe" required>
            </div>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
            <div class="form-group">
                <label for="email">Email Address *</label>
                <input type="email" id="email" name="email" value="john@example.com" required>
            </div>
            
            <div class="form-group">
                <label for="phone">Phone Number *</label>
                <input type="tel" id="phone" name="phone" value="+1234567890" required>
            </div>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
            <div class="form-group">
                <label for="package">Tour Package *</label>
                <input type="text" id="package" name="package_name" value="Everest Base Camp" required>
            </div>
            
            <div class="form-group">
                <label for="date">Preferred Date</label>
                <input type="date" id="date" name="preferred_date">
            </div>
        </div>
        
        <div class="form-group">
            <label for="groupSize">Group Size</label>
            <input type="number" id="groupSize" name="group_size" value="2" min="1">
        </div>
        
        <div class="form-group">
            <label for="notes">Special Requirements</label>
            <textarea id="notes" name="special_requirements" rows="3" placeholder="Any special requirements or questions..."></textarea>
        </div>
        
        <button type="submit">Submit Test Registration</button>
    </form>
    
    <div id="result"></div>
</div>

<div class="section">
    <h2>Recent Registrations in Database</h2>
    <div id="registrations"></div>
</div>

<script>
document.getElementById('testForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    const data = Object.fromEntries(formData);
    
    const resultDiv = document.getElementById('result');
    resultDiv.innerHTML = '<div class="result info">Submitting registration...</div>';
    
    try {
        const response = await fetch('<?php echo PROJECT_URL; ?>/register_process.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (result.success) {
            resultDiv.innerHTML = `
                <div class="result success">
                    <strong>✓ Registration Submitted Successfully!</strong>
                    <p>Reference Number: <code>${result.data.reference_no}</code></p>
                    <p>Record ID: <code>${result.data.id}</code></p>
                    <p>Message: ${result.message}</p>
                </div>
            `;
            e.target.reset();
            setTimeout(loadRegistrations, 500);
        } else {
            resultDiv.innerHTML = `
                <div class="result error">
                    <strong>✗ Registration Failed</strong>
                    <p>${result.message}</p>
                </div>
            `;
        }
    } catch (error) {
        resultDiv.innerHTML = `
            <div class="result error">
                <strong>✗ Error</strong>
                <p>${error.message}</p>
            </div>
        `;
    }
});

function loadRegistrations() {
    fetch('<?php echo PROJECT_URL; ?>/api/registrations-list.php')
        .then(r => r.json())
        .then(data => {
            const regDiv = document.getElementById('registrations');
            if (data.success && data.data.length > 0) {
                let html = '<table><thead><tr><th>Ref</th><th>Name</th><th>Email</th><th>Package</th><th>Date</th><th>Status</th></tr></thead><tbody>';
                data.data.forEach(reg => {
                    html += `<tr>
                        <td><code>${reg.reference_no}</code></td>
                        <td>${reg.first_name} ${reg.last_name}</td>
                        <td>${reg.email}</td>
                        <td>${reg.package_name || '-'}</td>
                        <td>${reg.created_at.split(' ')[0]}</td>
                        <td>${reg.status}</td>
                    </tr>`;
                });
                html += '</tbody></table>';
                regDiv.innerHTML = html;
            } else {
                regDiv.innerHTML = '<p>No registrations yet.</p>';
            }
        })
        .catch(e => {
            document.getElementById('registrations').innerHTML = '<div class="result error">Could not load registrations</div>';
        });
}

loadRegistrations();
</script>

</div>

</body>
</html>
