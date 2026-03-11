<?php

class TicketService {

    public $id;
    public $title;
    public $status;
    public $priority;
    public $assignee;
    public $time; 
    public $description;

    public function __construct($data) {
        $this->id = htmlspecialchars($data["project-id"] ?? ''); 
        $this->title = htmlspecialchars($data["project-name"] ?? ''); 
        $this->status = htmlspecialchars($data["ticket-status"] ?? '');
        $this->priority = htmlspecialchars($data["ticket-priority"] ?? '');
        $this->assignee = htmlspecialchars($data["collaborators"] ?? '');
    }

   public function set_new_row() {
        return [
            "id" => $this->id,
            "title" => $this->title,
            "priority" => ucfirst($this->priority), // Met la 1ère lettre en majuscule
            "assignee" => $this->assignee,
            "status" => $this->status
        ];
    }

    public function isValid() {
        return !empty($this->id) && !empty($this->title);
    }
}