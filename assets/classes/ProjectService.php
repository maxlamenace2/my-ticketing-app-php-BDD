<?php

class ProjectService {

    public $id;
    public $name;
    public $details;
    public $collaborators;

    public function __construct($data)
    {
        $this->id = htmlspecialchars($data["project-id"] ?? '');
        $this->name = htmlspecialchars($data["project-name"] ?? '');
        $this->details = htmlspecialchars($data["project-details"] ?? '');
        $this->collaborators = htmlspecialchars($data["collaborators"] ?? '');
    }
    
    public function set_new_row() { // Doit s'appeler exactement comme ça
        $collaboratorsArray = array_map('trim', explode(',', $this->collaborators));

        return [
            "id" => $this->id,
            "name" => $this->name,
            "description" => $this->details,
            "team" => $collaboratorsArray 
        ];
    }

    public function isValid() {
        return !empty($this->id) && !empty($this->name);
    }
}