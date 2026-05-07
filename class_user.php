<?php
    class User{
        private $host="localhost";
        private $felhNev="root";
        private $jelszo="";
        private $ab="pizzahot";
        private $kapcsolat;

        public function __construct() {
            try {
                $this->kapcsolat = new mysqli(
                    $this->host,
                    $this->felhNev,
                    $this->jelszo,
                    $this->ab
                );
                $this->kapcsolat->set_charset("utf8mb4");
            } catch (mysqli_sql_exception $e) {
                throw new Exception(
                    "Adatbázis kapcsolódási hiba: " . $e->getMessage(),
                    $e->getCode()
                );
            }
        }

        public function reg_felhasznalo($nev, $email, $jelszo){
            $jelszo = md5($jelszo);

            // már regisztrált?
            $sql = "SELECT felhAzon FROM felhasznalo WHERE email = '$email'";
            $result = $this->kapcsolat->query($sql);

            if ($result->num_rows == 0){
                $stmt=$this->kapcsolat->prepare(
                    "INSERT INTO felhasznalo (nev, email, jelszo, jog, bejelentkezett)
                     VALUES (?, ?, ?, 'user', 0)"
                );
                $stmt->bind_param("sss", $nev, $email, $jelszo);
                return $stmt->execute();
            }
            else { 
                return false;
            }
        }

        public function bejelentkezes($emailNev, $jelszo){
            $titkosJelszo = md5($jelszo);

            $sql="SELECT * FROM felhasznalo 
                  WHERE (email = '$emailNev' OR nev = '$emailNev') 
                  AND jelszo = '$titkosJelszo'";

            $result = $this->kapcsolat->query($sql);

            if ($result->num_rows == 1) {
                $_SESSION['login'] = true;
                $user_data = $result->fetch_array(MYSQLI_ASSOC);
                $felhAzon = $user_data['felhAzon'];
                $_SESSION['felhAzon'] = $felhAzon;

                // bejelentkezett mező frissítése
                $sql="UPDATE felhasznalo SET bejelentkezett = 1 WHERE felhAzon = $felhAzon";
                $this->kapcsolat->query($sql);

                return true;
            }
            else{
                return false;
            }
        }

        public function get_nev($felhAzon){
            $sql="SELECT nev FROM felhasznalo WHERE felhAzon = $felhAzon";
            $result = $this->kapcsolat->query($sql);
            $user_data = $result->fetch_array(MYSQLI_ASSOC);
            echo $user_data['nev'];
        }

        public function isAdmin($felhAzon){
            $sql="SELECT jog FROM felhasznalo WHERE felhAzon = $felhAzon";
            $result = $this->kapcsolat->query($sql);
            $row = $result->fetch_array(MYSQLI_ASSOC);

            if ($row['jog'] == "admin"){return true;}
            return false;
        }

        public function get_session(){
            return $_SESSION['login'] ?? false;
        }

        public function kijelentkezes() {
            $felhAzon = $_SESSION['felhAzon'];

            $sql="UPDATE felhasznalo SET bejelentkezett = 0 WHERE felhAzon = $felhAzon";
            $this->kapcsolat->query($sql);

            $_SESSION = [];
            session_destroy();
        }

        public function aktivok(){
            $sql = "SELECT nev, email FROM felhasznalo WHERE bejelentkezett = 1";
            return $this->kapcsolat->query($sql);
        }

        public function megjelenit_aktivok($matrix){
            while($sor = $matrix->fetch_assoc()){
                echo $sor['nev'] . " (" . $sor['email'] . ")<br>";
            }
        }
    }
?>
