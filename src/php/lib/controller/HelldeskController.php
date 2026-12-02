<?php

namespace OCA\LehrerZimmerOnline\Controller;


use OCA\LehrerZimmerOnline\helldesk\HelldeskDatabaseHandler;
use OCP\IRequest;
use OCA\LehrerZimmerOnline\RuntimeData;
use OCA\LehrerZimmerOnline\helldesk\Ticket;
use function OCA\LehrerZimmerOnline\helldesk\getHelldeskConfiguration;

class HelldeskController {

    private IRequest $request;
    private HelldeskDatabaseHandler $dbHandler;
    private RuntimeData $runtimeData;

    public function __construct(IRequest $request, RuntimeData $runtimeData) {
        if ($runtimeData->get("userid")===null) throw new \Exception("KEINE BENUTZERANMELDUNG");
        $this->request=$request;
        $runtimeData->set("helldeskConfig",getHelldeskConfiguration());
        $this->dbHandler=new HelldeskDatabaseHandler($runtimeData->get("DB"));
        $this->runtimeData=$runtimeData;
    }

    public function initDatabase() {
        $this->dbHandler->initDatabase();
    }



    public function handleRequest() {
        switch($this->request->getParams()["cmd"]) {
            case 'get_initial_data':
                break;
            case 'create_ticket':
                $ticket=new Ticket($this->runtimeData->get("DB"),$this->request->getParams());
                $ticket->save();
                return $ticket;
                break;
            case 'get_all_tickets':
                return $this->dbHandler->getAllTickets();
                break;
            case 'remove_ticket':
                return $this->dbHandler->removeTicket($this->request->getParams()["id"]);
                break;

        }
    }



}
