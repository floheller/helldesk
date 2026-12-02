var url_nextcloud;
try {
    url_nextcloud=OC.generateUrl('/apps/lehrerzimmer_online/helldesk_request');
} catch(e) {}

class AjaxHandler2 {

    constructor(str_path_prefix = '') {
        this.path_prefix = str_path_prefix;
        this.logging = true;
        if (this.path_prefix.endsWith('/'))
            this.path_prefix = this.path_prefix.substr(0, this.path_prefix.length - 1);
    }
    stopLogging() {
        this.logging = false;
    }
    startLogging() {
        this.logging = true;
    }
    doLogging() {
        return this.logging;
    }
    sendBackJason(obj, resolve) {
        let jsonData;
        if ((typeof obj === "object") && (obj !== null)) {
            jsonData = obj;
        }
        else
            try {
                jsonData = JSON.parse(obj);
            }
            catch (err) {
                if (obj.indexOf('LoginEvent') > -1) {
                    window.location.href = "index.php";
                    return null;
                }
                document.head.innerHTML = "";
                document.body.style.backgroundColor = "red";
                document.body.innerHTML = "<h2>Es trat ein Fehler auf</h2>";
                document.body.innerHTML += "<h3>" + err + "</h3>";
                document.body.innerHTML += "<pre>" + obj + "</pre>";
                return null;
            }
            if (resolve) {
                if (jsonData.consoleOutput != undefined) {
                    console.log(jsonData.consoleOutput);
                }
                resolve(jsonData);
            }
    }
    static transformMultidimensionalArrays(json, key = '', new_json = []) {
        if (json == null)
            json = "";
        if (Array.isArray(json)) {
            for (let i = 0; i < json.length; i++) {
                let new_key = '';
                if (key !== '')
                    new_key = key + "[]";
                else
                    new_key = String(i);
                AjaxHandler.transformMultidimensionalArrays(json[i], new_key, new_json);
            }
        }
        else if (typeof json === "object") {
            for (let myKey of Object.keys(json)) {
                let new_key = null;
                if (key !== '')
                    new_key = key + "[" + encodeURIComponent(myKey) + "]";
                else
                    new_key = encodeURIComponent(myKey);
                AjaxHandler.transformMultidimensionalArrays(json[myKey], new_key, new_json);
            }
        }
        else {
            new_json.push(key + '=' + encodeURIComponent(json));
        }
        return new_json.join('&');
    }

    static postAjax(url, data, success) {
        if (url_nextcloud) url=url_nextcloud;
        let params = typeof data == 'string' ? data : AjaxHandler.transformMultidimensionalArrays(data);
        var xhr = window.XMLHttpRequest ? new XMLHttpRequest() : new ActiveXObject("Microsoft.XMLHTTP");
        xhr.open('POST', url);
        xhr.onreadystatechange = function () {
            if (xhr.readyState > 3 && xhr.status == 200) {
                success(xhr.responseText);
            }
        };
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.setRequestHeader('Content-type', 'application/x-www-form-urlencoded; charset=UTF-8');

        //Hier muss der Reques-Token noch eingefügt werden!!
        //if (oc_requesttoken != undefined)
        try {
            xhr.setRequestHeader('requesttoken',OC.requestToken); //oc_requesttoken);
        } catch{}
        xhr.send(params);
        return xhr;
    }
    static postAndGetJson(url, data = {}, success) {

        if (document.querySelector(".ajax-loader")) document.querySelector(".ajax-loader").style.display='block';

        AjaxHandler2.postAjax(url, data, function (returnstr) {
            if (document.querySelector(".ajax-loader")) document.querySelector(".ajax-loader").style.display='none';
            let json = null;
            try {
                json = JSON.parse(returnstr);
            }
            catch (err) {
                document.body.innerHTML = returnstr;
            }
            if (json)
                success(json);
        });
    }

    static postAsync(url, data = {}) {
        return new Promise((resolve, reject) => {
            try {
                AjaxHandler2.postAndGetJson(url, data, (response) => {
                    resolve(response);
                });
            } catch (err) {
                reject(err);
            }
        });
    }
    /**Mehrfache aufrufe
     *
     */
    static async callSequential(requests) {
        const results = [];
        for (const {url, data} of requests) {
            const res = await AjaxHandler2.postAsync(url, data);
            results.push(res);
        }
        return results;
    }

    // Nutzung
    // callSequential([{url:'/a', data:{x:1}}, {url:'/b', data:{x:2}}]);


}
