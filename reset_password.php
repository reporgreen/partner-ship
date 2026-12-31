
<?php
$token = $_GET['token'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Password | PartnerShip</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-5">

            <div class="card shadow-sm p-4">
                <h3 class="text-center mb-3">Reset Password</h3>

                <form id="resetForm">

                    <input type="hidden" name="token"
                           value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">

                    <div class="mb-3">
                        <label class="form-label">New Password</label>
                        <input type="password"
                               name="password"
                               class="form-control"
                               minlength="8"
                               required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Confirm Password</label>
                        <input type="password"
                               name="confirm_password"
                               class="form-control"
                               minlength="8"
                               required>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        Update Password
                    </button>

                </form>

                <p id="message" class="text-center mt-3"></p>
            </div>

        </div>
    </div>
</div>

<script>
document.getElementById('resetForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const form = e.target;
    const password = form.password.value;
    const confirmPassword = form.confirm_password.value;
    const message = document.getElementById('message');

    if (password !== confirmPassword) {
        message.textContent = 'Passwords do not match.';
        return;
    }

    try {
        const response = await fetch('api/reset_password.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                token: form.token.value,
                password: password
            })
        });

        const data = await response.json();
        message.textContent = data.message;

        if (data.success) {
            form.reset();
        }

    } catch (error) {
        message.textContent = 'Something went wrong. Please try again.';
    }
});
</script>

</body>
</html>
