<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login untuk lanjut</title>
</head>
<body>
<form action="{{route('login.post')}}" method="post">
    @csrf
    @error('email')
        <p>{{ $message }}</p>
    @enderror
    <table cellspacing="0">
        <tr>
            <td><label for="email">email</label></td>
            <td><input type="email" name="email" id="email" placeholder="name@example.com" value="{{ old('email') }}" required></td>
        </tr>
        <tr>
            <td><label for="password">password</label></td>
            <td><input type="password" name="password" id="password" required></td>
        </tr>
    </table>
    <button type="submit">Login</button>
</form>
</body>
</html>
