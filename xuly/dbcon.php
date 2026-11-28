<?php
class dbcon {
    public $host = "localhost", $user = "root", $pass = "", $dbname = "thuvien";
    private $db;

    function __construct() {
        $this->db = new mysqli($this->host, $this->user, $this->pass, $this->dbname);
        $this->db->set_charset("utf8mb4");
    }

    // Kiểm tra username hoặc email đã tồn tại chưa
    function TonTaiUser($username, $email) {
        $username = $this->db->real_escape_string($username);
        $email    = $this->db->real_escape_string($email);
        $kq = $this->db->query("SELECT id FROM users WHERE username='$username' OR email='$email'");
        return $kq->num_rows > 0;
    }

    // Thêm tài khoản mới, mật khẩu được băm trước khi lưu
    function XuLyDangKy($hoten, $email, $username, $pass) {
        $hoten    = $this->db->real_escape_string($hoten);
        $email    = $this->db->real_escape_string($email);
        $username = $this->db->real_escape_string($username);
        $hash     = password_hash($pass, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (hoten, email, username, password) VALUES ('$hoten','$email','$username','$hash')";
        return $this->db->query($sql);
    }

    // Xử lý đăng nhập
    function XuLyDangNhap($user, $pass) {
        $sql = "SELECT id, hoten, email, username, password, role 
                FROM users 
                WHERE username = ? OR email = ? 
                LIMIT 1";
                
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("ss", $user, $user);
        $stmt->execute();
        
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $row = $result->fetch_assoc();
            
            // Kiểm tra mật khẩu đã băm bằng password_verify
            if (password_verify($pass, $row['password'])) {
                $stmt->close();
                return $row; // Đăng nhập thành công, trả về mảng thông tin user
            }
        }
      
        $stmt->close();
        return false; // Đăng nhập thất bại
    }
}
?>