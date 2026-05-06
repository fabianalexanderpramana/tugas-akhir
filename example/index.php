<!DOCTYPE html>
<html>
<head>
    <script src="../secure-form/frontend/secure-form.js"></script>
</head>
<body>
    <secure-form action="submit.php" method="POST"
        csrf-endpoint="../secure-form/backend/verify.php"
        csrf-methods="syn,sds"
        csrf-samesite="Strict">
        <label>Input Text:</label><br>
        <input type="text" name="text" required><br><br>

        <button type="submit">Kirim</button>
    </secure-form>
</body>
</html>

