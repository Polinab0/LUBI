
<?php

class Settings {

    private $dbCon;

    public function __construct($dbCon) {
        $this->dbCon = $dbCon;
    }

    // Get website settings
    public function getSettings() {

        $query = $this->dbCon->prepare(
            "SELECT * FROM site_settings
             WHERE settingID = 1"
        );

        $query->execute();

        return $query->fetch(PDO::FETCH_ASSOC);
    }

    // Update website settings
    public function updateSettings(
        $description,
        $rules,
        $contactEmail,
        $accentColor
    ) {

        $query = $this->dbCon->prepare(
            "UPDATE site_settings
             SET description = :description,
                 rules = :rules,
                 contactEmail = :contactEmail,
                 accentColor = :accentColor
             WHERE settingID = 1"
        );

        return $query->execute([
            ':description' => $description,
            ':rules' => $rules,
            ':contactEmail' => $contactEmail,
            ':accentColor' => $accentColor
        ]);
    }
}
