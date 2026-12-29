<!DOCTYPE html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #333333; line-height: 1.5;">
    <p>Hi {{ $firstName }},</p>
    <p>We received a request to reset the password of your account.</p>
    <p><a href="{{ $resetLink }}">Reset your password</a></p>
    <p>This link works for {{ $minutes }} minutes. If you did not ask for it, you can ignore this email: your password stays the same.</p>
</body>
</html>
