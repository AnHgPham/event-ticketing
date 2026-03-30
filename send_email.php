<?php
/**
 * Gửi email xác nhận/ chào mừng bằng PHPMailer (SMTP Gmail)
 * - Hàm send_email($recipient_email, $recipient_name, $event_details, $booking_id)
 * - Thiết lập SMTP, tạo HTML email, gửi và trả về true/false
 * - Lưu ý cấu hình App Password cho Gmail
 */
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Tải PHPMailer từ thư mục libs
require 'libs/PHPMailer/src/Exception.php';
require 'libs/PHPMailer/src/PHPMailer.php';
require 'libs/PHPMailer/src/SMTP.php';

function send_email($recipient_email, $recipient_name, $event_details, $booking_id) {
    // Cấu hình SMTP (Sử dụng Gmail SMTP)
    // LƯU Ý: Cần thay thế bằng thông tin Gmail và App Password của bạn
    $smtp_username = 'an.113tin.cva@gmail.com'; // Thay thế bằng email của bạn
    $smtp_password = 'fzeqwfbzgwhqoqdl'; // Thay thế bằng App Password của bạn (đã loại bỏ khoảng trắng)
    $from_email = 'an.113tin.cva@gmail.com';
    $from_name = 'EventHub Booking System';

    $mail = new PHPMailer(true);

    try {
        // Cấu hình Server Settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtp_username;
        $mail->Password   = $smtp_password;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // Hoặc ENCRYPTION_STARTTLS
        $mail->Port       = 465; // 465 cho SMTPS, 587 cho STARTTLS

        // Cấu hình Recipients
        $mail->setFrom($from_email, $from_name);
        $mail->addAddress($recipient_email, $recipient_name);

        // Cấu hình Content
        $mail->isHTML(true);
        if ($booking_id === 'WELCOME') {
            $mail->Subject = 'Chào mừng đến với EventHub - Nền tảng Đặt vé Sự kiện Hàng đầu!';
        } else {
            $mail->Subject = 'Xác nhận Đặt chỗ Thành công - EventHub - #' . $booking_id;
        }
        
        $body = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 5px; }
                    .header { background-color: #007bff; color: white; padding: 10px 20px; text-align: center; border-radius: 5px 5px 0 0; }
                    .content { padding: 20px; }
                    .details { margin-top: 20px; border-top: 1px solid #eee; padding-top: 15px; }
                    .details p { margin: 5px 0; }
                    .footer { margin-top: 30px; font-size: 0.9em; color: #777; text-align: center; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <?php if ($booking_id === 'WELCOME'): ?>
                        <h2>Chào mừng đến với EventHub</h2>
                    <?php else: ?>
                        <h2>Xác nhận Đặt chỗ Thành công</h2>
                    <?php endif; ?>
                    </div>
                    <div class='content'>
                        <p>Xin chào <strong>{$recipient_name}</strong>,</p>
                        
                        <?php if ($booking_id === 'WELCOME'): ?>
                            <p>Chúng tôi rất vui mừng chào đón bạn đến với EventHub! Tài khoản của bạn đã được tạo thành công.</p>
                            <p>Bây giờ bạn có thể đăng nhập để khám phá và đặt vé cho hàng ngàn sự kiện hấp dẫn.</p>
                            <p style="text-align:center; margin: 20px 0;">
                                <a href="https://nguyenlong05052005.gamer.gd/event-ticketing/login.php" style="background-color: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; font-weight: bold;">Đăng nhập ngay</a>
                            </p>
                            <p>Chúc bạn có những trải nghiệm tuyệt vời với EventHub!</p>
                        <?php else: ?>
                            <p>Cảm ơn bạn đã đặt chỗ tại EventHub! Dưới đây là chi tiết đặt chỗ của bạn:</p>
                            
                            <div class='details'>
                                <p><strong>Mã Đặt chỗ:</strong> #{$booking_id}</p>
                                <p><strong>Sự kiện:</strong> {$event_details['name']}</p>
                                <p><strong>Địa điểm:</strong> {$event_details['location']}</p>
                                <p><strong>Ngày & Giờ:</strong> {$event_details['date']}</p>
                                <p><strong>Số lượng vé:</strong> {$event_details['quantity']}</p>
                                <p><strong>Tổng cộng:</strong> {$event_details['total_price']}</p>
                            </div>

                            <p>Vui lòng giữ email này để tham gia sự kiện. Nếu có bất kỳ thắc mắc nào, vui lòng liên hệ với chúng tôi.</p>
                        <?php endif; ?>
                        <p>Trân trọng,</p>
                        <p>Đội ngũ EventHub</p>
                    </div>
                    <div class='footer'>
                        <p>Đây là email tự động, vui lòng không trả lời.</p>
                    </div>
                </div>
            </body>
            </html>
        ";
        
        $mail->Body = $body;
        if ($booking_id === 'WELCOME') {
            $mail->AltBody = 'Chào mừng đến với EventHub! Tài khoản của bạn đã được tạo thành công. Bạn có thể đăng nhập ngay.';
        } else {
            $mail->AltBody = 'Xác nhận Đặt chỗ Thành công - EventHub - #' . $booking_id . "\n\n" .
                             "Sự kiện: {$event_details['name']}\n" .
                             "Ngày & Giờ: {$event_details['date']}\n" .
                             "Tổng cộng: {$event_details['total_price']}";
        }

        $mail->send();
        return true;
    } catch (Exception $e) {
        // Ghi log lỗi để debug
        error_log("Lỗi gửi email: {$mail->ErrorInfo}");
        return false;
    }
}

// Ví dụ về cấu trúc dữ liệu sự kiện (sẽ được lấy từ database)
/*
$event_data = [
    'name' => 'Concert Rock 2025',
    'location' => 'Sân vận động A, Hà Nội',
    'date' => '20/11/2025 20:00',
    'quantity' => 2,
    'total_price' => '1,500,000 VNĐ'
];
send_booking_confirmation_email('nguoidung@example.com', 'Nguyễn Văn A', $event_data, 'BK123456');
*/
?>
