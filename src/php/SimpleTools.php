<?php
namespace OCA\LehrerZimmerOnline\core\tools;


class SimpleTools
{

    public static function startswith($string, $query) {
        return substr($string, 0, strlen($query)) === $query;
    }

    public static function endswith($string, $query) {
        return substr($string, strlen($string)-strlen($query))=== $query;
    }
    /**
    * verbindet zwei Strings zu einem Pfad
    * @param string $1
    * erster Teil
    * @param string $2
    * zweiter Teil des Strings
    */
    public static function joinpath($s1,$s2)
    {
        if (!self::endswith($s1,'/')) $s1 .= "/";
        if (self::startswith($s2,'/')) $s2=self::substring($s2,1);
        return $s1 . $s2;
    }


    public static function find($string, $query) {

        if ($string!=='' && !is_string($string))
        {
            print_r($string);
            throw new \Exception("ist kein String");
        }

        $pos=strpos($string, $query);
        if ($pos === false) return -1;
        return $pos;
    }

    public static function substring($string, $start, $end=-1) {
        if ($end==-1) return substr ( $string , $start );
        $length=$end-$start;
        return substr($string, $start, $length);
    }

    public static function charAt($string, $pos) {
        return substr($string,$pos, 1);
    }

    public static function inkeys($obj, $dict) {
        if (isset($dict[$obj])) return True;
        return False;
    }

    public static function exec_pdo_statement($pdo, $sql_string_or_statement, $array_of_values=null, $bool_return_last_inset_id=false) 
    {
        $stmt=null;

        if (is_string($sql_string_or_statement))
        {
            $stmt=$pdo->prepare($sql_string_or_statement);
        }
        else
        {
            $stmt=$sql_string_or_statement;
        }
        if ($array_of_values!=null && count($array_of_values)>0)
        {
            for ($i=0;$i<count($array_of_values);$i++)
                $stmt->bindValue($i+1,$array_of_values[$i]);
        }

        $stmt->execute();
        if (!$bool_return_last_inset_id)
            return $stmt;
        else
        {
            try
            {
                return $pdo->lastInsertId();
            }
            catch (Exception $e)
            {
                return -1;
            }
        }
    }
    
    public static function exec_pdo_statement_Nextcloud($pdo, $sql_string_or_statement, $array_of_values=null, $string_table_name_for_last_insert_command=null) 
    {
        $stmt=null;

        if (is_string($sql_string_or_statement))
        {
            $stmt=$pdo->prepare($sql_string_or_statement);
        }
        else
        {
            $stmt=$sql_string_or_statement;
        }
        if ($array_of_values !== null && count($array_of_values)>0)
        {
            for ($i=0;$i<count($array_of_values);$i++)
                $stmt->bindValue($i+1,$array_of_values[$i]);
        }

        $stmt->execute();
        if ($string_table_name_for_last_insert_command == null)
            return $stmt;
        else
        {
            try
            {
                return $pdo->lastInsertId($string_table_name_for_last_insert_command );
            }
            catch (Exception $e)
            {
                return -1;
            }
        }
    }
    /**
    * Erstellt ein neues Array mit allen keys , die in $array_keys gespeichert sind
    * $array_to_filter: Array mit allen (auch ungefilterten) Werte
    * $array_keys: Schlüssel, nach denen gefiltert werden soll
    */

    public static function get_filtered_array($array_to_filter,$array_keys,$bool_keys_and_values=true)
    {
        $new_array=array();
        foreach ($array_keys as $key)
        {
            if (issset($array_to_filter[$key]))
            {
                if ($bool_keys_and_values)
                    $new_array[$key]=$array_to_filter[$key];
                else array_push($new_array,$array_to_filter[$key]);
            }
        }

        return $new_array;
    }

  /** Liefert die erste Zeile des Arrays des Ergebnisses der sql-Abfrage zurück.
    * @param \PDO $pdo das PDO-Objekt
    * @param string $sql die SQL-Anweisung
    * @param array $array_of_values (fakultatives) Array mit Werten f. SQL-Abfrage
    */

    public static function exec_pdo_and_get_first_line($pdo, $sql_string, $array_of_values=null)
    {
        $res=self::exec_pdo_and_get_assoc($pdo, $sql_string, $array_of_values);
        if (count($res)<1) return null;
        return $res[0];
    }


    public static function exec_pdo_and_get_assoc($pdo, $sql_string, $array_of_values=null)
    {
        $stmt=self::exec_pdo_statement($pdo,$sql_string,$array_of_values);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public static function exec_and_get_row_count($pdo, $sql_string_or_statement, $array_of_values=null)
    {
        /*Führt ein Statement aus und liefert die Anzahl der veränderten Zeilen zurück.*/
        $stmt=self::exec_pdo_statement($pdo, $sql_string_or_statement, $array_of_values);
        return $stmt->rowCount();

    }

    public static function indexOf($elem, $array)
    {
        $key = array_search($elem, $array);
        if ($key===false) return -1;
        return $key;
    }

    public static function connectDB($pdo=null) {
        try{
            if($pdo==null || !($pdo instanceof \PDO)){
                $db_path=null;
                if
                    ($pdo !== null)
                    {
                        $db_path="sqlite:" . $pdo;
                    }
                else
                    $db_path="sqlite:testdb.sqlite";

                $pdo =new \PDO($db_path,"","",array(\PDO::ATTR_PERSISTENT => true));
                $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            }
            return $pdo;
        } catch(\PDOException $e) {
            echo $e->getMessage();
            print "\nError in connectDB():".$e->getMessage() . "\n";
        }
        return null;
    }

    public static function einfache_schuelelerzeile_einlesen(&$db,$schuelerschluessel)
    {
        if (!inkeys($db,'schueler')) $db['schueler']=[];
        $sql=str_concat('SELECT * FROM nbp_schueler WHERE schuelerschluessel="',$schuelerschluessel,'"');
        $db['schueler']=self::exec_pdo_and_get_assoc($db['pdo'],$sql)[0];
    }

    public static function str_concat()
    {
        if (func_num_args()<1) return;
        $result='';
        foreach (func_get_args() as $arg)
            $result .= $arg;
        return $result;
    }

    /**
    * wandelt einen String in einen int-bool (0 oder 1) um.
    *
    * @return int
    */

    public static function str2intbool($mystring)
    {
        if ($mystring==='1' || strtolower($mystring)==='true') return 1;
        return 0;
    }

    public static function consoleInput($text)
    {
        echo $text;
        return trim(fgets(STDIN));
        $handle = fopen ("php://stdin","rb");
        $line = fgets($handle);
        return trim($line);
    }

    /**
    * erstellt einen (?,?,?,..)-String für in-Statements,
    * je nachdem, wie groß $my_array ist.
    * @return string (?,?..)
    */

    public static function createInStatementString(array $my_array):string
    {
        $result='(';
        for ($i=0;$i<count($my_array);$i++)
        {
            if ($i>0) $result .= ',';
            $result .= '?';
        }
        return $result . ')';
    }
    /**
     * Legt einen Datensatz in der Tabelle $table_name mit dem 
     * assoziativen Array $new_dataset_as_assoc an.
     * Liefert den automatisch erzeugten Primärschlüssel zurück.
     */
    public static function insertNewDataset($pdo,$table_name,$new_dataset_as_assoc)
    {
        $str_sql="INSERT INTO $table_name ";
        $my_field_str='';
        $my_values=array();
        foreach ($new_dataset_as_assoc as $key=>$value)
        {
            if ($my_field_str!=='') $my_field_str.=',';
            $my_field_str .= $key;
            array_push($my_values,$value);
        }
        $str_sql .= "($my_field_str) VALUES " . \core\tools\SimpleTools::createInStatementString($my_values);
        return \core\tools\SimpleTools::exec_pdo_statement($pdo,$str_sql,$my_values,true);
    }
    
    public static function updateDatasetRow($pdo,$table_name,$dataset_as_assoc,$primary_key_column_name)
    {
        $str_sql="UPDATE $table_name SET ";
        $my_field_str='';
        $my_values=array();
        $primary_key_value=null;
        foreach ($dataset_as_assoc as $key=>$value)
        {
            if ($key !== $primary_key_column_name)
            {
                if ($my_field_str!=='') $my_field_str.=',';
                $my_field_str .= $key . '=?';
                array_push($my_values,$value);
            }
            else
                $primary_key_value=$value;
        }
        if ($primary_key_value === null) throw new \Exception("Kein gültiger Primärschlüssel '$primary_key_column_name' im Datensatz vorhanden!");
        array_push($my_values,$primary_key_value);
        $str_sql .= $my_field_str . ' WHERE ' . $primary_key_column_name . '=?;';
        return \core\tools\SimpleTools::exec_pdo_statement($pdo,$str_sql,$my_values,true);
    }



}
