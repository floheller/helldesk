<?PHP


class Controller {};

class HelldeskController extends Controller {

    private $userId;
    private $runtimeData;
    private static $dbWrapper;
    private static $myRequest;


    public function __construct($AppName, IRequest $request, IDBConnection $connection, $UserId)
    {
        parent::__construct($AppName, $request);
        $this->runtimeData=array();
        $this->runtimeData["DB"]=$connection;
        $this->runtimeData["request"]=$request;
        $this->runtimeData["userid"]=$UserId;
        if ($UserId==null) die("keine USERID!!");
        self::$myRequest=$request;
        $this->userId = $UserId;
    }
}
