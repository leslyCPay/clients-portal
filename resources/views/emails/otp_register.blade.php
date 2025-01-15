<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your OTP</title>
    <style>
        body {
            font-family: sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f4f4f4;
            color: #333;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }
        .logo {
            text-align: center;
            margin-bottom: 20px;
        }
        .logo img {
            max-width: 200px; /* Adjust as needed */
            height: auto;
        }
        .otp-code {
            font-size: 24px;
            font-weight: bold;
            text-align: center;
            padding: 10px;
            background-color: #f0f0f0;
            border-radius: 5px;
            margin-bottom: 20px;
            letter-spacing: 5px; /* Adds space between characters */
        }
        .footer {
            text-align: center;
            margin-top: 20px;
            font-size: 12px;
            color: #777;
        }

        /* Responsive adjustments for smaller screens */
        @media screen and (max-width: 480px) {
          .container {
            padding: 10px;
          }
          .otp-code {
            font-size: 20px;
          }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <img width="151px" src="{{ asset($mailData['image_path']).'/email/ITLegal_logo.svg' }}" alt="ITLegal" />
        </div>
        <p>Hi there,</p>
        <p>Please use the following One-Time Password (OTP) to complete your action:</p>
        <div class="otp-code">
            {{'otp_code'}}
        </div>
        <p>This OTP is valid for a short period. Do not share it with anyone.</p>
        <p>If you did not request this OTP, please contact us immediately.</p>
        <div class="footer">
            &copy; {{'current_year'}} Your Company Name. All rights reserved.
        </div>
    </div>
</body>
</html>
