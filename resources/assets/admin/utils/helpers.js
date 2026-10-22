import Moment from 'moment'

export const correctDate = (gpsDatetime) => {
    var gpsMin = gpsDatetime.substr(8, 2);
    var gpsCompareTime = gpsDatetime.substr(0, 8);
    gpsCompareTime = parseInt(gpsCompareTime, 10);

    //Server time
    var d = new Date();
    let serverYear = d.getFullYear().toString().substr(2, 4);
    let serverMonth = ('0' + (d.getMonth() + 1)).slice(-2);
    var serverDay = ('0' + d.getDate()).slice(-2);
    var serverTime = ('0' + d.getHours()).slice(-2);
    var serverMinute = ('0' + d.getMinutes()).slice(-2);
    var serverSeconds = ('0' + d.getSeconds()).slice(-2);

    var serverCompareTime = serverYear + serverMonth + serverDay + serverTime;
    serverCompareTime = parseInt(serverCompareTime, 10);

    if (gpsCompareTime > serverCompareTime) {
        let correctGpsDate = "" + serverCompareTime + serverMinute + serverSeconds;
        return str2time(correctGpsDate);
        // return parseInt(correctGpsDate, 10);
    } else {
        // return parseInt(gpsDatetime, 10)
        return str2time(gpsDatetime);
        ;
    }
};


export const str2time = (str) => {
    if (typeof str !== 'undefined' && str !== null && str !== '') {
        let str1 = str.toString();
        let timeArr = str1.match(/.{1,2}/g);
        let timeStr = '20' + timeArr[0] + "-" + timeArr[1] + "-" + timeArr[2] + " " + timeArr[3] + ":" + timeArr[4] + ":" + timeArr[5];
        return timeStr;
    }
    return str;
};


export function getDate(date) {
    if (typeof date === 'string' || date instanceof String) {
        return date;
    } else {
        if ((new Date(date)).toString() !== "Invalid Date") {
            return Moment(date).format("YYYY-MM-DD");
        } else {
            return Moment(date * 1).format("YYYY-MM-DD");
        }
    }
}


export const isValidCoord = (val) => {
    if (val > 1 && val != 0 && val < 360 && val != null) {
        return true;
    }
    return false;
}

export const isFloat = (n) => {
    return Number(n) === n && n % 1 !== 0;
}

export const setStatus = (type, val) => {
    console.log(type, val);
    switch (type) {
        case "online":
            if (val == 1) {
                return "green";
            }
            if (val == 2) {
                return "yellow";
            }
            return "";
            break;
        default:
            break;
    }
}


export const sec2time = (seconds) => {
    seconds = parseInt(seconds);
    let day = Math.floor(seconds / 86400);
    let hour = Math.floor(seconds / 3600) % 24;
    let min = moment.duration(seconds, "seconds").minutes() + "мин ";
    let sec = moment.duration(seconds, "seconds").seconds() + "ceк ";

    if (day > 0) {
        return day + "өдөр " + hour + "цаг " + min;
    }

    if (hour > 0 && hour < 24) {
        return hour + "цаг " + min + sec;
    }
    return min + sec;
}


function drawPolygon() {
    let vm = this;
    let geoJson = window.init.state.geoData.polygon;
    vm.$data.fences = geoJson.map(item => {
        let polygon = {
            color: item.color,
            weight: 1,
            name: item.name
        };
        this.getLatlngFromGeoJSON(item.coordinates).then(latlngs => {
            polygon.latlngs = latlngs;
        });
        return polygon;
    });

    console.log(vm.$data.fences);
}

function getLatlngFromGeoJSON(geoJson) {
    return new Promise(function (resolve, reject) {
        let coordinates = JSON.parse(geoJson);
        coordinates = coordinates[0].geometry.coordinates[0];
        let latlngs = [];
        coordinates.forEach(c => {
            let latlng = [c[1], c[0]];
            latlngs.push(latlng);
        });
        resolve(latlngs);
    });
}

Number.prototype.formatMoney = function (n, x) {
    var re = '\\d(?=(\\d{' + (x || 3) + '})+' + (n > 0 ? '\\.' : '$') + ')';
    return this.toFixed(Math.max(0, ~~n)).replace(new RegExp(re, 'g'), '$&,');
}

// Drag-and-drop helpers ported from workspace (used by ws_ task management feature)
export const applyDrag = (arr, dragResult) => {
    const { removedIndex, addedIndex, payload } = dragResult;
    if (removedIndex === null && addedIndex === null) return arr;
    const result = [...arr];
    let itemToAdd = payload;
    if (removedIndex !== null) itemToAdd = result.splice(removedIndex, 1)[0];
    if (addedIndex !== null) result.splice(addedIndex, 0, itemToAdd);
    return result;
};

export const generateItems = (count, creator) => {
    const result = [];
    for (let i = 0; i < count; i++) result.push(creator(i));
    return result;
};
