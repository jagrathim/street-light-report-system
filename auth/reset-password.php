
href="../css/style.css">

</head>

<body>

<div class="form-container">

    <div class="form-box">

        <h2>Reset Password</h2>

        <?php if (!empty($message)) { ?>

            <p style="color:red;">
                <?php echo htmlspecialchars($message); ?>
            </p>

        <?php } ?>

        <form method="POST" action="reset-password.php">

            <input
                type="password"
                name="password"
                placeholder="New Password"
                required
                minlength="6"
            >

            <input
                type="password"
                name="confirm"
                placeholder="Confirm Password"
                required
                minlength="6"
            >

            <button type="submit">
                Reset Password
            </button>

        </form>

        <p>

            <a href="login.php">
                Back to Login
            </a>

        </p>

    </div>

</div>

</body>

</html>