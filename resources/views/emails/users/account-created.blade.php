<!DOCTYPE html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #333333; line-height: 1.5;">
    <p>Hi {{ $firstName }},</p>
    <p>An account was created for this email address at checkout. Set a password to sign in to it.</p>
    <p><a href="{{ $setPasswordLink }}">Set your password</a></p>
    <p>This link works for {{ $hours }} hours. After that, use "Forgot password" on the sign-in page to get a new one.</p>
</body>
</html>
