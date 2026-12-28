<?php

// Giao diện đăng nhập vào hệ thống.

session_start();

if (isset($_SESSION['user'])) {
  if ($_SESSION['user']['roleID'] == 1) {
    header("Location: ../admin/index.php");
  } else {
    header("Location: ../member/home.php");
  }
  exit;
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>Đăng nhập</title>
  <link rel="stylesheet" href="../assets/css/login.css">
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>

<body class="min-h-screen flex items-center justify-center bg-[#2A53A2] px-4 relative">

  <a href="view_schedule.php" class="absolute top-6 left-6 text-white text-2xl hover:scale-110 transition-transform">
    <i class="bi bi-chevron-left"></i>
  </a>

  <div class="
    bg-white
    w-[95%] 
    md:w-full
    max-w-[550px]     
    rounded-2xl
    shadow-xl
    px-3 py-10 
    md:px-6 
    md:py-20 
    flex flex-col items-center
  ">

    <h2 class="
      text-[20px]
      md:text-[32px]
      font-bold
      tracking-tight
      uppercase
      text-gray-800
      mb-1
      md:mb-3
      text-center
      whitespace-nowrap
    ">
      Đăng nhập hệ thống
    </h2>
    <img src="../assets/images/line.jpg" alt="" class="w-24 mb-3 md:mb-6" />

    <a href="../auth/google-login.php" class="flex justify-center w-full">
      <button type="button" class="
        flex items-center 
        w-full 
        max-w-[400px] 
        bg-[#2A53A2] 
        border border-[#2A53A2]
        rounded-lg
        p-[1px]
        hover:bg-[#1f3f82] 
        transition-all 
        duration-200
        overflow-hidden
      ">
        <div class="bg-white p-2.5 rounded-l-md flex items-center justify-center">
          <img src="https://upload.wikimedia.org/wikipedia/commons/c/c1/Google_%22G%22_logo.svg" alt="Google Logo"
            class="w-5 h-5" />
        </div>

        <span class="
          flex-grow
          text-white
          text-[15px] 
          font-bold
          uppercase
          tracking-wider
          text-center
          pr-6
        ">
          Tiếp tục với Google
        </span>
      </button>
    </a>

  </div>
</body>

</html>